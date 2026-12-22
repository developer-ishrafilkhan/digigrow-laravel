@extends('emails.layout')
@section('body')
<h1 style="margin:0 0 16px;font-size:20px;color:#1c1917;">{{ $heading }}</h1>
<div>{!! $bodyHtml !!}</div>
@endsection
