@extends('layouts.app')

@section('title', 'Admin Tools')

@section('content')
<div class="container py-5">
    <h1 class="mb-4">Administrative Tools</h1>

    @if ($count > 0)
        <div class="row">
            @forelse ($tools as $tool)
                <div class="col-md-4 mb-4">
                    <a href="{{ $tool->url }}" class="card text-decoration-none h-100 shadow-sm hover-shadow" style="transition: box-shadow 0.3s;">
                        <div class="card-body d-flex flex-column">
                            <div class="display-4 mb-2">
                                {{ $tool->icon }}
                            </div>
                            <h5 class="card-title">{{ $tool->name }}</h5>
                            @if ($tool->description)
                                <p class="card-text text-muted">{{ $tool->description }}</p>
                            @endif
                            @if ($tool->package)
                                <small class="text-secondary mt-auto">
                                    <em>{{ $tool->package }}</em>
                                </small>
                            @endif
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-muted">No tools available.</p>
                </div>
            @endforelse
        </div>
    @else
        <p class="text-muted">No admin tools registered.</p>
    @endif
</div>

<style>
    .hover-shadow:hover {
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
    }
</style>
@endsection
