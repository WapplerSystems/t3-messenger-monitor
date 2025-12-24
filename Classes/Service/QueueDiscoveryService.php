<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Service;

use Psr\Container\ContainerInterface;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;
use Symfony\Component\Messenger\Transport\Receiver\ReceiverInterface;
use WapplerSystems\MessengerMonitor\Domain\Dto\QueueInfo;

final class QueueDiscoveryService
{
    public function __construct(
        private readonly ContainerInterface $container,
    ) {}

    /**
     * @return QueueInfo[] keyed by queue name
     */
    public function discoverQueues(): array
    {
        $receiverLocatorId = 'messenger.receiver_locator';
        if (!$this->container->has($receiverLocatorId)) {
            return [];
        }

        $locator = $this->container->get($receiverLocatorId);

        $names = $this->extractReceiverNames($locator);
        $queues = [];

        foreach ($names as $name) {
            $receiver = $this->getReceiverSafe($locator, $name);
            if (!$receiver instanceof ReceiverInterface) {
                continue;
            }

            $listable = $receiver instanceof ListableReceiverInterface;
            $countable = method_exists($receiver, 'count');

            // failure transport heuristics: commonly "failed" or ends with ".failed"
            $isFailure = ($name === 'failed') || str_ends_with($name, '.failed');

            $queues[$name] = new QueueInfo(
                name: $name,
                type: $receiver::class,
                listable: $listable,
                countable: $countable,
                isFailureTransport: $isFailure,
                dsnRedacted: null // optional: später DSN redacted aus Konfig ergänzen
            );
        }

        ksort($queues);
        return $queues;
    }

    private function getReceiverSafe(object $locator, string $name): ?object
    {
        if (method_exists($locator, 'getReceiver')) {
            /** @var object $receiver */
            $receiver = $locator->getReceiver($name);
            return $receiver;
        }

        // Symfony intern: ReceiverLocator implementiert oft ContainerInterface
        if ($locator instanceof ContainerInterface && $locator->has($name)) {
            return $locator->get($name);
        }

        return null;
    }

    /**
     * Best effort extraction of receiver names from ReceiverLocator across Symfony versions.
     *
     * @return string[]
     */
    private function extractReceiverNames(object $locator): array
    {
        // If Symfony provides a method (varies by version), use it
        foreach (['getReceiverNames', 'getAvailableReceiverNames', 'getReceivers'] as $method) {
            if (!method_exists($locator, $method)) {
                continue;
            }
            $result = $locator->{$method}();

            // getReceivers() may return array<string, ReceiverInterface>
            if (is_array($result)) {
                $keys = array_keys($result);
                if ($keys !== range(0, count($keys) - 1)) {
                    return array_values(array_map('strval', $keys));
                }
                return array_values(array_map('strval', $result));
            }

            if ($result instanceof \Traversable) {
                $names = [];
                foreach ($result as $k => $v) {
                    $names[] = is_string($k) ? $k : (string)$v;
                }
                return array_values(array_unique($names));
            }
        }

        // Reflection fallback: try to read internal map of receivers
        try {
            $ref = new \ReflectionObject($locator);
            foreach (['receivers', 'receiverMap', 'receiverServiceIds'] as $propName) {
                if (!$ref->hasProperty($propName)) {
                    continue;
                }
                $prop = $ref->getProperty($propName);
                $prop->setAccessible(true);
                $val = $prop->getValue($locator);
                if (is_array($val)) {
                    return array_values(array_map('strval', array_keys($val)));
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        return [];
    }
}
