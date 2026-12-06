@extends('layouts.app', ['title' => 'Sửa '.$label, 'heading' => 'Sửa '.$label])

@section('content')
    <div class="page-intro">
        <h2>{{ $contact->name }}</h2>
        <a class="secondary-button" href="{{ route($resource.'.index') }}">← Quay lại</a>
    </div>
    <form class="panel stack-form directory-edit" method="POST" action="{{ route($resource.'.update', $contact) }}">
        @csrf
        @method('PATCH')
        <label>Tên *
            <input name="name" value="{{ old('name', $contact->name) }}" maxlength="255" required>
        </label>
        <label>Số điện thoại
            <input type="tel" name="phone" value="{{ old('phone', $contact->phone) }}" maxlength="30">
        </label>
        <label>Email
            <input type="email" name="email" value="{{ old('email', $contact->email) }}" maxlength="255">
        </label>
        <label>Địa chỉ
            <textarea name="address" maxlength="500">{{ old('address', $contact->address) }}</textarea>
        </label>
        <button class="primary-button">Lưu thay đổi</button>
    </form>
@endsection
