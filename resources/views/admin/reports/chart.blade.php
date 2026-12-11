<section class="panel report-chart">
    <h3>{{ $title }}</h3>
    @php($maximum = max(1, $values->max() ?? 0))
    @if ($values->isEmpty())
        <p class="muted">{{ $empty }}</p>
    @else
        <ul class="report-chart-series">
            @foreach ($values as $label => $value)
                <li>
                    <span>{{ $label }}</span>
                    <meter min="0" max="{{ $maximum }}" value="{{ $value }}" aria-hidden="true"></meter>
                    <strong>{{ number_format($value, 0, ',', '.') }}{{ isset($unit) ? ' '.$unit : '' }}</strong>
                </li>
            @endforeach
        </ul>
    @endif
</section>
