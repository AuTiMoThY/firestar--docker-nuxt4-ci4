<?php

namespace Config;

use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => \App\Filters\AuthFilter::class,
        'permission'    => \App\Filters\PermissionFilter::class,
        'ratelimit'     => \App\Filters\RateLimitFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
            // 'toolbar',  // Debug Toolbar（已關閉，避免持續寫入 writable/debugbar/）
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            'cors',
            // 'honeypot',
            // 'csrf',
            // 'invalidchars',
        ],
        'after' => [
            // 'honeypot',
            // 'secureheaders',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        // 為所有後台 API 路由套用認證（排除登入、登出和前台提交表單的路由）
        'auth' => [
            'before' => [
                'admins/get',
                'admins/get-by-id',
                'admins/add',
                'admins/update',
                'admins/delete',
                'admins/me',
                'structure/*',
                'module/*',
                'role/*',
                'permission/*',
                'company-base/save',   // GET 開放給前台未登入撈資料，僅 save 需登入
                'new-products/update',
                'products/add',
                'products/update',
                'products/delete',
                'products-category/add',
                'products-category/update',
                'products-category/delete',
                'products-category/update-sort-order',
                'products-color/*',
                'products-label/*',
                'color-list/*',
                'upload/*',
                'docs/*',
                'home-banner/add',
                'home-banner/update',
                'home-banner/delete',
                'home-banner/update-sort-order',
                'home-links/update',
                'home-top-pdt/add',
                'home-top-pdt/update',
                'home-top-pdt/delete',
                'home-top-pdt/update-sort-order',
                'home-new-pdt/update',
                '/bicycle/add',
                '/bicycle/update',
                '/bicycle/delete',
                '/bicycle/update-sort-order',
                '/bicycle-category/add',
                '/bicycle-category/update',
                '/bicycle-category/delete',
                '/bicycle-category/update-sort-order',
                '/app-about/save',
                '/app-legal/save',
                '/app-faq/save',
                '/app-faq-category/add',
                '/app-faq-category/update',
                '/app-faq-category/delete',
                '/app-faq-category/update-sort-order',
                '/app-faq-item/add',
                '/app-faq-item/update',
                '/app-faq-item/delete',
                '/app-faq-item/update-sort-order',
                'app-store/add',
                'app-store/update',
                'app-store/delete',
                'app-store/update-sort-order',
                'dashboard/stats',
            ],
        ],
        // 為登入 API 套用 Rate Limiting
        'ratelimit' => [
            'before' => [
                'admins/login',
            ],
        ],
    ];
}
