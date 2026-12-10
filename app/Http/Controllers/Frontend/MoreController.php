<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Banner;

class MoreController extends Controller
{
    private const UNAVAILABLE_FEATURES = [
        'competitions' => 'Competitions',
        'traders-club' => 'XM Traders Club',
        'marketplace' => 'Marketplace',
        'educational-videos' => 'Educational Videos',
        'quick-start' => 'Quick Start',
        'live-education' => 'Live Education',
        'interactive-tutorials' => 'Interactive Tutorials',
        'platform-tutorials' => 'Platform Tutorials',
        'live-chat' => 'Live Chat',
    ];

    public function index()
    {
        return view('customer_portal.user.more', [
            'banners' => Banner::query()->where('status', true)->get(),
            'sections' => $this->sections(),
        ]);
    }

    public function feature(string $feature)
    {
        abort_unless(isset(self::UNAVAILABLE_FEATURES[$feature]), 404);

        return view('customer_portal.user.more-feature', [
            'feature' => __(self::UNAVAILABLE_FEATURES[$feature]),
        ]);
    }

    private function sections(): array
    {
        return [
            [
                'id' => 'popular',
                'label' => __('Popular'),
                'items' => [
                    $this->featureItem('competitions', 'trophy'),
                ],
            ],
            [
                'id' => 'rewards',
                'label' => __('Rewards'),
                'items' => [
                    $this->routeItem(__('Bonuses'), 'gift', route('user.offers')),
                    $this->routeItem(__('Refer a Friend'), 'refer', route('user.referral')),
                    $this->featureItem('traders-club', 'diamond'),
                    $this->featureItem('marketplace', 'marketplace'),
                ],
            ],
            [
                'id' => 'tools',
                'label' => __('Tools'),
                'items' => [],
            ],
            [
                'id' => 'education',
                'label' => __('Education'),
                'items' => [
                    $this->featureItem('educational-videos', 'play'),
                    $this->featureItem('quick-start', 'quick-start'),
                    $this->featureItem('live-education', 'microphone'),
                    $this->routeItem(__('Event Schedule'), 'calendar', route('user.economic_calendar')),
                    $this->featureItem('interactive-tutorials', 'tutorial'),
                    $this->featureItem('platform-tutorials', 'platform-tutorial'),
                ],
            ],
            [
                'id' => 'funding',
                'label' => __('Funding'),
                'items' => [
                    $this->routeItem(__('Deposit'), 'deposit', route('user.deposit.methods')),
                    $this->routeItem(__('Withdraw'), 'withdraw', route('user.withdraw.view')),
                    $this->routeItem(__('MyWallet'), 'wallet', route('user.wallet.index')),
                ],
            ],
            [
                'id' => 'platforms',
                'label' => __('Platforms'),
                'items' => [
                    $this->routeItem(__('MT5 Platform'), 'platform', route('user.platform')),
                    $this->routeItem(__('MT4 Platform'), 'platform', route('user.downloads')),
                ],
            ],
            [
                'id' => 'support',
                'label' => __('Support'),
                'items' => [
                    $this->routeItem(__('Help Center'), 'chat', route('user.ticket.index')),
                    $this->featureItem('live-chat', 'headset'),
                    $this->routeItem(__('Submit a Question'), 'question', route('user.ticket.new')),
                ],
            ],
        ];
    }

    private function routeItem(string $label, string $icon, string $destination): array
    {
        return [
            'label' => $label,
            'icon' => $icon,
            'destination' => $destination,
        ];
    }

    private function featureItem(string $feature, string $icon): array
    {
        return [
            'label' => __(self::UNAVAILABLE_FEATURES[$feature]),
            'icon' => $icon,
            'destination' => route('user.more.feature', $feature),
        ];
    }
}
