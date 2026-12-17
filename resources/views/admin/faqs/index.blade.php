@extends('layouts.admin')

@section('title', 'FAQs - Retrotech Admin')
@section('page_heading', 'FAQs')

@section('admin-content')
    <div style="max-width: 1100px; margin: 0 auto;">
        @include('admin.faqs.list')
    </div>
@endsection
