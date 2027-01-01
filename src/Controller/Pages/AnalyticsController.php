<?php

namespace Wexample\SymfonyAnalyticsDs\Controller\Pages;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Wexample\SymfonyAnalytics\Enum\AnalyticsAudience;
use Wexample\SymfonyAnalytics\Enum\AnalyticsDimension;
use Wexample\SymfonyAnalytics\Security\AnalyticsAccessVoter;
use Wexample\SymfonyAnalytics\Service\AnalyticsApiStatsService;
use Wexample\SymfonyAnalytics\Service\AnalyticsStatsService;
use Wexample\SymfonyAnalytics\Service\AnalyticsStorageService;
use Wexample\SymfonyAnalytics\Service\AnalyticsTodayService;
use Wexample\SymfonyAnalytics\Service\ChartPoint\AnalyticsApiChartPointProvider;
use Wexample\SymfonyAnalytics\Service\ChartPoint\AnalyticsCompositionChartPointProvider;
use Wexample\SymfonyAnalytics\Service\ChartPoint\AnalyticsCountriesChartPointProvider;
use Wexample\SymfonyAnalytics\Service\ChartPoint\AnalyticsTodayChartPointProvider;
use Wexample\SymfonyAnalytics\Service\ChartPoint\AnalyticsTrafficChartPointProvider;
use Wexample\SymfonyAnalyticsDs\Traits\SymfonyAnalyticsDsBundleClassTrait;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyLoader\Controller\AbstractPagesController;

/**
 * What is going on in the site now, then its audience over a period: its
 * figures, its course, where it comes from, where it is, of the people, the
 * robots or both, and what it weighs in the database. What is going on now
 * is drawn from what the page is rendered with, then read again every
 * minute while the page is seen (the loader's PollingService); every other
 * part reads the api for the period the period-nav of the page says, and
 * reads it again when it changes. The holders of symfony-analytics' `access_role`.
 */
#[Route(path: '/analytics/', name: 'analytics_')]
#[IsGranted(AnalyticsAccessVoter::ATTRIBUTE)]
final class AnalyticsController extends AbstractPagesController
{
    use SymfonyAnalyticsDsBundleClassTrait;

    final public const string ROUTE_INDEX = 'analytics_index';

    #[Route(path: '', name: 'index')]
    #[MenuItem(MenuItem::GROUP_ADMIN, 30)]
    public function index(
        AnalyticsStatsService $stats,
        AnalyticsStorageService $storage,
        AnalyticsTodayService $today,
        AnalyticsApiStatsService $api,
    ): Response {
        $sizes = $storage->getSizes();

        return $this->renderPage('index', [
            'today_chart' => AnalyticsTodayChartPointProvider::getChartName(),
            'today' => [
                'windows' => array_keys(AnalyticsTodayService::WINDOWS),
                // Its first drawing; the page reads it again from the api.
                'summary' => $today->summarize(),
            ],
            'composition_chart' => AnalyticsCompositionChartPointProvider::getChartName(),
            'traffic_chart' => AnalyticsTrafficChartPointProvider::getChartName(),
            'countries_chart' => AnalyticsCountriesChartPointProvider::getChartName(),
            // None where the api is not counted: its section is left out.
            'api_chart' => $api->isEnabled() ? AnalyticsApiChartPointProvider::getChartName() : null,
            'dimensions' => array_map(static fn (AnalyticsDimension $dimension): string => $dimension->value, AnalyticsDimension::cases()),
            'storage_size' => null === $sizes ? null : array_sum($sizes),
            'retention' => [
                'human' => $stats->getRetentionMonths(AnalyticsAudience::HUMAN),
                'suspect' => $stats->getRetentionMonths(AnalyticsAudience::SUSPECT),
                'declared' => $stats->getRetentionMonths(AnalyticsAudience::DECLARED),
            ],
        ]);
    }
}
