<?php

namespace App\Livewire\Layout;

use App\Services\SearchService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $q = '';

    public function mount(): void
    {
        $this->q = trim((string) request('q', ''));
    }

    public function goToSearch(): void
    {
        $q = trim($this->q);
        $this->redirect(route('search', $q !== '' ? ['q' => $q] : []), navigate: false);
    }

    #[Computed]
    public function results(): array
    {
        $q = trim($this->q);
        $user = Auth::user();
        if (! $user || mb_strlen($q) < 2) {
            return ['files' => collect(), 'folders' => collect(), 'total' => 0];
        }

        $results = app(SearchService::class)->search($user, [
            'query' => $q,
            'search_on' => 'all',
            'sort_by' => 'created_at',
            'sort_dir' => 'desc',
        ]);

        return [
            'files' => $results['files']->take(5),
            'folders' => $results['folders']->take(5),
            'total' => $results['total'],
        ];
    }

    public function render()
    {
        return view('livewire.layout.global-search');
    }
}
