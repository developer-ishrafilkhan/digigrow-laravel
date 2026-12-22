{{-- From / To date filter. Goes inside a GET filter form; needs $from and $to (Y-m-d or null). --}}
<label class="dg-date-range-field" title="From date">
    <span>From</span>
    <input name="from" type="date" class="dg-input" value="{{ $from }}" @if($to) max="{{ $to }}" @endif>
</label>
<label class="dg-date-range-field" title="To date">
    <span>To</span>
    <input name="to" type="date" class="dg-input" value="{{ $to }}" @if($from) min="{{ $from }}" @endif>
</label>
