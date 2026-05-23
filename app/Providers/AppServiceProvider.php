<?php

namespace App\Providers;

use App\Contracts\TaskDraftGeneratorInterface;
use App\Services\Ai\MockAiTaskDraftGenerator;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TaskDraftGeneratorInterface::class, MockAiTaskDraftGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
