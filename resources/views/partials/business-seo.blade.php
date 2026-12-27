{{-- Store data for a business profile. Pushed into <head> from business.blade.php. --}}
@php
    $seoStore = \App\Support\BusinessSeo::store($business, route('business.show', $business));
@endphp
@if($seoStore)
<script type="application/ld+json">{!! \App\Support\BusinessSeo::json($seoStore) !!}</script>
@endif
