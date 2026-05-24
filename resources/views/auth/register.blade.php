@extends('layouts.app')

@section('title', 'Регистрация - Фотостудия Luna')

@section('content')
    <div class="login-section">
        <div class="w-layout-blockcontainer main-container w-container">
            <div class="w-layout-cell single-cell">
                <h2 class="login-main-title login-title-with-border">Регистрация</h2>
                <div class="login-form-block w-form">
                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <input class="input-style w-input @error('name') error-input @enderror"
                                       maxlength="256"
                                       name="name"
                                       placeholder="Имя *"
                                       type="text"
                                       value="{{ old('name') }}"
                                       required autofocus autocomplete="name"/>
                                @error('name')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <input class="input-style w-input @error('email') error-input @enderror"
                                       maxlength="256"
                                       name="email"
                                       placeholder="Email *"
                                       type="email"
                                       value="{{ old('email') }}"
                                       required autocomplete="username"/>
                                @error('email')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <input class="input-style w-input @error('phone') error-input @enderror"
                                       maxlength="256"
                                       name="phone"
                                       placeholder="Телефон *"
                                       type="text"
                                       value="{{ old('phone') }}"
                                       required/>
                                @error('phone')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <input class="input-style w-input @error('password') error-input @enderror"
                                       maxlength="256"
                                       name="password"
                                       placeholder="Пароль *"
                                       type="password"
                                       required autocomplete="new-password"/>
                                @error('password')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <input class="input-style w-input @error('password_confirmation') error-input @enderror"
                                       maxlength="256"
                                       name="password_confirmation"
                                       placeholder="Повторите пароль *"
                                       type="password"
                                       required autocomplete="new-password"/>
                                @error('password_confirmation')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <input type="submit"
                               data-wait="Пожалуйста, подождите..."
                               class="submit-button w-button"
                               value="Зарегистрироваться"/>

                        <div class="login-links">
                            <a href="{{ route('login') }}">Уже зарегистрированы? Войти</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
