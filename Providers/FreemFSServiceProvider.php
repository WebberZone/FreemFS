<?php

namespace Modules\FreemFS\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\FreemFS\Controller;

class FreemFSServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'freemfs');

        \Route::group(['middleware' => ['web', 'auth'], 'prefix' => \Helper::getSubdirectory()], function () {
            \Route::post('freemfs/products', Controller::class.'@save')->name('freemfs.save');
            \Route::get('freemfs/status/{conversationId}/{productId}', Controller::class.'@status')
                ->where(['conversationId' => '[0-9]+', 'productId' => '[0-9]+'])->name('freemfs.status');
        });

        \Eventy::addFilter('settings.sections', function ($sections) {
            $sections['freemfs'] = ['title' => 'FreemFS', 'icon' => 'credit-card'];
            return $sections;
        });
        \Eventy::addFilter('settings.section_settings', function ($settings, $section) {
            return $section === 'freemfs' ? ['freemfs_placeholder' => true] : $settings;
        }, 20, 2);
        \Eventy::addFilter('settings.view', function ($view, $section) {
            return $section === 'freemfs' ? 'freemfs::settings' : $view;
        }, 20, 2);
        \Eventy::addAction('conversation.before_prev_convs', function ($customer, $conversation) {
            if ($conversation->id && auth()->check() && auth()->user()->can('view', $conversation)) {
                $products = Controller::names();
                echo view('freemfs::sidebar', compact('conversation', 'products'))->render();
            }
        }, 20, 2);
    }
}
