<?php
/*
 * This file is part of the CLIENTXCMS project.
 * This file is the property of the CLIENTXCMS association. Any unauthorized use, reproduction, or download is prohibited.
 * For more information, please consult our support: clientxcms.com/client/support.
 * Year: 2024
 */
?>
@extends('admin.settings.sidebar')
@section('title', __('sitemap::admin.title'))
@section('setting')
    <div class="card">
        <h4 class="font-semibold uppercase text-gray-600 dark:text-gray-400">
            {{ __('sitemap::admin.title') }}
        </h4>
        <p class="mb-2 font-semibold text-gray-600 dark:text-gray-400">
            {{ __('sitemap::admin.description') }}
        </p>

        <form action="{{ route('admin.sitemap.save') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin/shared/textarea', ['name' => 'content', 'label' => __('global.content'), 'Inverifiedvalue' => $content, 'rows' => 10])
            <button type="submit" class="btn btn-primary mt-3 ">{{ __('global.save') }}</button>
            <button type="submit" name="regenerate" class="btn btn-danger mt-3 ml-2 confirmation-popup">{{ __('global.reset') }}</button>

        </form>

@endsection
