@extends('layouts.app')

@section('meta_title', $page->getTranslation('meta_title', app()->getLocale()) ?: $page->getTranslation('title', app()->getLocale()))
@section('meta_description', $page->getTranslation('meta_description', app()->getLocale()) ?: __('messages.tagline'))

@section('content')
    <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <h1 class="text-3xl font-bold text-slate-900 mb-6">
            {{ $page->getTranslation('title', app()->getLocale()) }}
        </h1>
        <div class="prose prose-slate max-w-none bg-white p-8 rounded-xl border border-slate-200 shadow-sm">
            {!! $page->getTranslation('body', app()->getLocale()) !!}
        </div>
    </article>
@endsection
