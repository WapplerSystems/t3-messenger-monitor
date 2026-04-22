<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Controller\Backend;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use WapplerSystems\MessengerMonitor\Service\EnvelopeReaderService;
use WapplerSystems\MessengerMonitor\Service\QueueDiscoveryService;

#[AsController]
final class MessengerMonitorController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly QueueDiscoveryService $queueDiscoveryService,
        private readonly EnvelopeReaderService $envelopeReaderService,
    ) {}

    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $queues = $this->queueDiscoveryService->discoverQueues();

        $params = $request->getQueryParams();
        $selectedQueue = (string)($params['queue'] ?? '');
        $selectedStatus = (string)($params['status'] ?? '');
        $limit = (int)($params['limit'] ?? 50);

        if ($limit <= 0 || $limit > 200) {
            $limit = 50;
        }

        // Default: select first queue if none selected
        if ($selectedQueue === '' && $queues !== []) {
            $selectedQueue = (string)array_key_first($queues);
        }

        // Totals across all queues
        $totalPending = 0;
        $totalProcessing = 0;
        foreach ($queues as $q) {
            $totalPending += $q->pending;
            $totalProcessing += $q->processing;
        }

        // Load messages for selected queue
        $rows = [];
        if ($selectedQueue !== '') {
            $rows = $this->envelopeReaderService->listEnvelopes($selectedQueue, $selectedStatus, $limit);
        }

        $view = $this->moduleTemplateFactory->create($request);
        $view->assignMultiple([
            'queues' => $queues,
            'selectedQueue' => $selectedQueue,
            'selectedStatus' => $selectedStatus,
            'limit' => $limit,
            'rows' => $rows,
            'totalQueues' => count($queues),
            'totalPending' => $totalPending,
            'totalProcessing' => $totalProcessing,
        ]);

        return $view->renderResponse('Backend/Index');
    }
}
