@extends('layout')

@section('body-class', 'login-page')

@section('content')
  <div class="login-box">
    <h1>잠깐만요</h1>
    <p class="login-hint">요청이 너무 많았어요. 잠시 뒤에 다시 시도해 주세요.</p>
    <a class="btn" href="{{ url()->previous() }}">돌아가기</a>
  </div>
@endsection
