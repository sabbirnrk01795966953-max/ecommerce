@extends('layouts.store')
@section('title', $category->name_bn.' - '.($siteSettings['site_name'] ?? 'Trendy Deal BD'))
@section('content')
<div class="breadcrumb"><div class="container"><a href="{{ route('home') }}">হোম</a> <span>›</span> {{ $category->name_bn }}</div></div>
<section class="container section">
    <div class="section-row">
        <div><h1 class="page-title">{{ $category->name_bn }}</h1><p>{{ $products->total() }} টি পণ্য</p></div>
    </div>
    <div class="product-grid">
        @foreach($products as $product)
            @include('store.partials.product-card', ['product' => $product])
        @endforeach
    </div>
    {{ $products->links('vendor.pagination.default') }}
</section>
@endsection
