<?php

namespace Modules\FreemiusLite\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\FreemiusLite\Controller;

class FreemiusLiteServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'freemiuslite');

        \Route::group(['middleware' => ['web', 'auth'], 'prefix' => \Helper::getSubdirectory()], function () {
            \Route::post('freemiuslite/products', Controller::class.'@save')->name('freemiuslite.save');
            \Route::get('freemiuslite/status/{conversationId}/{productId}', Controller::class.'@status')
                ->where(['conversationId' => '[0-9]+', 'productId' => '[0-9]+'])->name('freemiuslite.status');
        });

        \Eventy::addFilter('settings.sections', function ($sections) {
            $sections['freemiuslite'] = ['title' => 'Glue for Freemius and Freescout', 'icon' => 'credit-card'];
            return $sections;
        });
        \Eventy::addFilter('settings.section_settings', function ($settings, $section) {
            return $section === 'freemiuslite' ? ['freemiuslite_placeholder' => true] : $settings;
        }, 20, 2);
        \Eventy::addFilter('settings.view', function ($view, $section) {
            return $section === 'freemiuslite' ? 'freemiuslite::settings' : $view;
        }, 20, 2);
        \Eventy::addAction('conversation.before_prev_convs', function ($customer, $conversation) {
            if ($conversation->id && auth()->check() && auth()->user()->can('view', $conversation)) {
                $products = Controller::names();
                echo view('freemiuslite::sidebar', compact('conversation', 'products'))->render();
            }
        }, 20, 2);
    }
}
