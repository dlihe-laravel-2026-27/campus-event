<x-layout title="Home | Campus Events">
    <div class="p-5 mb-4 bg-light rounded-3">
        <h1 class="display-5 fw-bold">Welcome to Campus Events</h1>
        <p class="lead">
            Find out what the clubs at the institute are organising, and register for the events you want to attend.
        </p>
        <a href="{{ route('events.index') }}" class="btn btn-primary btn-lg">Browse events</a>
        <a href="{{ route('about') }}" class="btn btn-outline-secondary btn-lg">Learn more</a>
    </div>
</x-layout>
