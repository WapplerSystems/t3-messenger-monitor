<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Service;

use Psr\Container\ContainerInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Stamp\DelayStamp;
use Symfony\Component\Messenger\Stamp\ErrorDetailsStamp;
use Symfony\Component\Messenger\Stamp\ReceivedStamp;
use Symfony\Component\Messenger\Stamp\SentStamp;
use Symfony\Component\Messenger\Stamp\TransportMessageIdStamp;
use Symfony\Component\Messenger\Transport\Receiver\ListableReceiverInterface;
use WapplerSystems\MessengerMonitor\Domain\Dto\EnvelopeRow;

final class EnvelopeReaderService
{
    public function __construct(
        private readonly ContainerInterface $container,
    ) {}

    /**
     * @return EnvelopeRow[]
     */
    public function listEnvelopes(string $queueName, string $status, int $limit = 50): array
    {
        $receiver = $this->getReceiver($queueName);
        if (!$receiver instanceof ListableReceiverInterface) {
            return [];
        }

        // MVP: queued/failed nutzen beide listable receiver -> all() und dann limitieren.
        // Achtung: bei großen Queues kann das teuer sein; später transport-spezifisch optimieren.
        $rows = [];
        $count = 0;

        foreach ($receiver->all() as $envelope) {
            if (!$envelope instanceof Envelope) {
                continue;
            }
            $rows[] = $this->mapEnvelope($envelope, $status);
            $count++;
            if ($count >= $limit) {
                break;
            }
        }

        return $rows;
    }

    public function countEnvelopes(string $queueName): ?int
    {
        $receiver = $this->getReceiver($queueName);

        // Some receivers implement count()
        if (is_object($receiver) && method_exists($receiver, 'count')) {
            try {
                /** @var int $c */
                $c = $receiver->count();
                return $c;
            } catch (\Throwable) {
                return null;
            }
        }
        return null;
    }

    private function getReceiver(string $queueName): ?object
    {
        $locatorId = 'messenger.receiver_locator';
        if (!$this->container->has($locatorId)) {
            return null;
        }
        $locator = $this->container->get($locatorId);

        if (method_exists($locator, 'getReceiver')) {
            return $locator->getReceiver($queueName);
        }
        if ($locator instanceof ContainerInterface && $locator->has($queueName)) {
            return $locator->get($queueName);
        }
        return null;
    }

    private function mapEnvelope(Envelope $envelope, string $status): EnvelopeRow
    {
        $message = $envelope->getMessage();
        $messageClass = is_object($message) ? $message::class : gettype($message);

        $transportMessageId = null;
        $stamp = $envelope->last(TransportMessageIdStamp::class);
        if ($stamp instanceof TransportMessageIdStamp) {
            $transportMessageId = (string)$stamp->getId();
        }

        // createdAt: best effort (SentStamp has timestamp in newer versions; otherwise n/a)
        $createdAt = null;
        $sent = $envelope->last(SentStamp::class);
        if ($sent instanceof SentStamp && method_exists($sent, 'getSentAt')) {
            $dt = $sent->getSentAt();
            if ($dt instanceof \DateTimeImmutable) {
                $createdAt = $dt;
            } elseif ($dt instanceof \DateTimeInterface) {
                $createdAt = \DateTimeImmutable::createFromInterface($dt);
            }
        }

        // availableAt: best effort via DelayStamp (approx)
        $availableAt = null;
        $delay = $envelope->last(DelayStamp::class);
        if ($delay instanceof DelayStamp && $createdAt instanceof \DateTimeImmutable) {
            $availableAt = $createdAt->modify('+' . ((int)$delay->getDelay()) . ' milliseconds');
        }

        // failedAt + error
        $failedAt = null;
        $errorMessage = null;

        $error = $envelope->last(ErrorDetailsStamp::class);
        if ($error instanceof ErrorDetailsStamp) {
            $errorMessage = $error->getExceptionMessage();
            $dt = $error->getExceptionDate();
            if ($dt instanceof \DateTimeInterface) {
                $failedAt = \DateTimeImmutable::createFromInterface($dt);
            }
        }

        // small hint: received
        $received = $envelope->last(ReceivedStamp::class);
        if ($received instanceof ReceivedStamp && $createdAt === null) {
            // no reliable timestamp, keep null
        }

        return new EnvelopeRow(
            messageClass: $messageClass,
            transportMessageId: $transportMessageId,
            createdAt: $createdAt,
            availableAt: $availableAt,
            failedAt: $failedAt,
            errorMessage: $errorMessage,
        );
    }
}
