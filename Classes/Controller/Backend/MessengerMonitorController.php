<?php

declare(strict_types=1);

namespace WapplerSystems\MessengerMonitor\Controller\Backend;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\View\TemplateView;
use WapplerSystems\MessengerMonitor\Service\EnvelopeReaderService;
use WapplerSystems\MessengerMonitor\Service\QueueDiscoveryService;

final class MessengerMonitorController
{
    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly QueueDiscoveryService $queueDiscoveryService,
        private readonly EnvelopeReaderService $envelopeReaderService,
        private readonly BackendViewFactory $backendViewFactory,
    ) {}

    public function indexAction(): ResponseInterface
    {
        $moduleTemplate = $this->moduleTemplateFactory->create($GLOBALS['TYPO3_REQUEST']);

        $queues = $this->queueDiscoveryService->discoverQueues();

        $selectedQueue = (string)GeneralUtility::_GP('queue');
        $selectedStatus = (string)GeneralUtility::_GP('status');
        $limit = (int)GeneralUtility::_GP('limit');

        if ($selectedStatus === '') {
            $selectedStatus = 'failed';
        }
        if ($limit <= 0 || $limit > 200) {
            $limit = 50;
        }

        // Default queue: prefer "failed" if status=failed, otherwise first queue
        if ($selectedQueue === '' && $queues !== []) {
            if ($selectedStatus === 'failed' && isset($queues['failed'])) {
                $selectedQueue = 'failed';
            } else {
                $selectedQueue = (string)array_key_first($queues);
            }
        }

        $rows = [];
        $count = null;

        if ($selectedQueue !== '' && isset($queues[$selectedQueue])) {
            if (in_array($selectedStatus, ['failed', 'queued'], true)) {
                $rows = $this->envelopeReaderService->listEnvelopes($selectedQueue, $selectedStatus, $limit);
                $count = $this->envelopeReaderService->countEnvelopes($selectedQueue);
            }
        }

        // Summary counts (best effort)
        $summary = [
            'queued' => null,
            'running' => null, // MVP n/a
            'failed' => null,
        ];
        if (isset($queues['failed'])) {
            $summary['failed'] = $this->envelopeReaderService->countEnvelopes('failed');
        }
        // queued summary: try first non-failure queue
        foreach ($queues as $q) {
            if ($q->isFailureTransport) {
                continue;
            }
            $summary['queued'] = $this->envelopeReaderService->countEnvelopes($q->name);
            break;
        }

        $view = $this->backendViewFactory->create($this->request, ['wapplersystems/messenger-monitor']);
        $view->getRenderingContext()->setControllerName('MessengerMonitor');
        $view->setTemplateRootPaths(['EXT:messenger_monitor/Resources/Private/Templates/']);

        $view->assignMultiple([
            'queues' => $queues,
            'selectedQueue' => $selectedQueue,
            'selectedStatus' => $selectedStatus,
            'limit' => $limit,
            'rows' => $rows,
            'count' => $count,
            'summary' => $summary,
        ]);

        $moduleTemplate->setContent($view->render('Backend/Index'));

        return new HtmlResponse($moduleTemplate->renderContent());
    }
}
