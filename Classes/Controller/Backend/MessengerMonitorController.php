<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Controller\Backend;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Http\JsonResponse;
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

        if ($selectedQueue === '' && $queues !== []) {
            $selectedQueue = (string)array_key_first($queues);
        }

        $totalPending = 0;
        $totalProcessing = 0;
        foreach ($queues as $q) {
            $totalPending += $q->pending;
            $totalProcessing += $q->processing;
        }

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

    public function ajaxAction(ServerRequestInterface $request): ResponseInterface
    {
        $queues = $this->queueDiscoveryService->discoverQueues();

        $params = $request->getQueryParams();
        $selectedQueue = (string)($params['queue'] ?? '');
        $selectedStatus = (string)($params['status'] ?? '');
        $limit = (int)($params['limit'] ?? 50);

        if ($limit <= 0 || $limit > 200) {
            $limit = 50;
        }

        if ($selectedQueue === '' && $queues !== []) {
            $selectedQueue = (string)array_key_first($queues);
        }

        $totalPending = 0;
        $totalProcessing = 0;
        foreach ($queues as $q) {
            $totalPending += $q->pending;
            $totalProcessing += $q->processing;
        }

        $rows = [];
        if ($selectedQueue !== '') {
            $rows = $this->envelopeReaderService->listEnvelopes($selectedQueue, $selectedStatus, $limit);
        }

        $queueData = [];
        foreach ($queues as $name => $q) {
            $queueData[$name] = [
                'name' => $q->name,
                'pending' => $q->pending,
                'processing' => $q->processing,
                'total' => $q->total,
            ];
        }

        $rowData = [];
        foreach ($rows as $row) {
            $rowData[] = [
                'id' => $row->id,
                'messageClass' => $row->messageClass,
                'queueName' => $row->queueName,
                'status' => $row->status,
                'createdAt' => $row->createdAt->format('Y-m-d H:i:s'),
                'availableAt' => $row->availableAt->format('Y-m-d H:i:s'),
                'deliveredAt' => $row->deliveredAt?->format('Y-m-d H:i:s'),
            ];
        }

        return new JsonResponse([
            'queues' => $queueData,
            'rows' => $rowData,
            'totalQueues' => count($queues),
            'totalPending' => $totalPending,
            'totalProcessing' => $totalProcessing,
            'selectedQueue' => $selectedQueue,
        ]);
    }
}
