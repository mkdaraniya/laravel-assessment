@extends('welcome')


@section('content')

    <!-- Show Result -->
    @if (session('discount_test_result'))
        @php $resData = session('discount_test_result'); @endphp
        <div class="alert alert-info">
            <p><strong>Discount:</strong> {{ $resData['discount']['code'] }}
                ({{ $resData['discount']['type'] }} {{ $resData['discount']['value'] }})</p>
            <p><strong>Base Amount:</strong> {{ number_format($resData['base'], 2) }}</p>
            <p><strong>Final:</strong> {{ number_format($resData['result']['final'], 2) }}</p>

            <h6>Breakdown:</h6>
            <ul>
                @foreach ($resData['result']['breakdown'] as $b)
                    <li>
                        ID: {{ $b['discount_id'] }} —
                        @if ($b['applied'])
                            ✅ Applied ({{ number_format($b['applied_amount'] ?? 0, 2) }})
                        @else
                            ❌ Skipped (reason: {{ $b['reason'] ?? 'n/a' }})
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Discount Form -->
    <form action="{{ route('discounts.test') }}" method="POST" class="card p-4 shadow">
        @csrf
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Discount Code</label>
                <input type="text" name="code" value="{{ old('code', 'HALF') }}" class="form-control">
                @error('code')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label">Base Amount</label>
                <input type="number" step="0.01" name="base_amount" value="{{ old('base_amount', '100') }}"
                    class="form-control">
                @error('base_amount')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label">Usage Cap (optional)</label>
                <input type="number" name="usage_cap" value="{{ old('usage_cap', '1') }}" class="form-control">
                @error('usage_cap')
                    <small class="text-danger">{{ $message }}</small>
                @enderror
            </div>
        </div>

        <button type="submit" class="btn btn-danger">Test Discount</button>
    </form>

@endsection
