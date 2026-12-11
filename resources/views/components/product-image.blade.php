@php
    $illustration = array_search(preg_replace('/^DEMO-/', '', $product->code), [
        'IP15-128', 'IP16-128', 'IP16PM-256', 'SSA56-128',
        'SSS25-256', 'SSS25U-256', 'XMRN14-128', 'XM14T-256',
        'XM15-256', 'OPRA5P-256', 'OPR13F-256', 'OPR13-256',
    ], true);
@endphp
@if ($product->image_url)
    <img class="{{ $imageClass }}" src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" referrerpolicy="no-referrer">
@elseif ($illustration !== false)
    <span class="{{ $imageClass }} phone-illustration" role="img" aria-label="Ảnh minh họa {{ $product->name }}"
        style="background-position: {{ ($illustration % 4) * 100 / 3 }}% {{ intdiv($illustration, 4) * 50 }}%"></span>
@endif
