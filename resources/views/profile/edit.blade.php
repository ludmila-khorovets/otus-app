@extends('layouts.app')

@section('title', 'Личный кабинет - Фотостудия Luna')

@section('content')
    <div class="profile-section">
        <div class="w-layout-blockcontainer main-container w-container">
            <div class="profile-header">
                <h2 class="profile-main-title login-title-with-border">Личный кабинет</h2>
            </div>

            <div class="profile-grid">
                <div class="profile-left">
                    <div class="profile-avatar">
                        <img src="{{ Vite::asset('resources/images/default-avatar.jpeg') }}" alt="Аватар">
                        <button class="change-avatar-btn">Изменить фото</button>
                    </div>

                    <div class="profile-user-info">
                        <h3 id="user-name">{{ $user->name }}</h3>
                        <p class="user-email">{{ $user->email }}</p>
                        <p class="user-phone">{{ $user->phone ?? 'Телефон не указан' }}</p>
                        <p class="user-registered">Зарегистрирован: {{ $user->created_at->format('d.m.Y') }}</p>
                    </div>
                </div>

                <div class="profile-right">
                    <form method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('patch')

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <label class="form-label">Имя</label>
                                <input class="input-style @error('name') error-input @enderror"
                                       maxlength="256"
                                       name="name"
                                       placeholder="Ваше имя"
                                       type="text"
                                       value="{{ old('name', $user->name) }}"
                                       required/>
                                @error('name')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <label class="form-label">Email</label>
                                <input class="input-style @error('email') error-input @enderror"
                                       maxlength="256"
                                       name="email"
                                       placeholder="Email"
                                       type="email"
                                       value="{{ old('email', $user->email) }}"
                                       required/>
                                @error('email')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-stack wf-layout-layout">
                            <div class="w-layout-cell form-cell">
                                <label class="form-label">Телефон</label>
                                <input class="input-style @error('phone') error-input @enderror"
                                       maxlength="256"
                                       name="phone"
                                       placeholder="Телефон"
                                       type="tel"
                                       value="{{ old('phone', $user->phone) }}"/>
                                @error('phone')
                                <div class="error-message">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <button type="submit" class="submit-button">
                            Сохранить изменения
                        </button>
                    </form>
                </div>
            </div>

            <div class="comments-section">
                <h3 class="bookings-title" style="margin-bottom: 20px;">Мои отзывы и комментарии</h3>

                <div class="comments-list">
                    @forelse($comments as $comment)
                        <div class="comment-item">
                            <div class="comment-header">
                    <span class="comment-target">
                        @if($comment->commentable instanceof \App\Models\Hall)
                            <strong>Зал:</strong>
                        @endif
                        {{ $comment->commentable->name ?? 'Не указан' }}
                    </span>
                                <div style="display: flex; align-items: center; gap: 15px;">
                        <span class="comment-date">
                            {{ $comment->created_at->format('d.m.Y H:i') }}
                        </span>

                                    <form method="POST" action="{{ route('comment.destroy', $comment->id) }}" onsubmit="return confirm('Вы уверены, что хотите удалить этот комментарий?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="comment-delete-btn">
                                            Удалить
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="comment-text">
                                {{ $comment->text }}
                            </div>
                        </div>
                    @empty
                        <p style="color: #adb5bd; font-style: italic;">Вы еще не оставляли комментариев.</p>
                    @endforelse
                </div>
            </div>

            <div class="bookings-section">
                <h3 class="bookings-title">Мои бронирования</h3>

                <div class="bookings-list">
                    @forelse($bookings as $book)
                        <div class="booking-item">
                            <div class="booking-info">
                                <span class="booking-hall">{{ $book->hall->name }}</span>
                                <span class="booking-date">{{ $book->date_time_range }}</span>

                                @if($book->equipment->isNotEmpty())
                                    <div class="booking-equipment"
                                         style="font-size: 0.8em; color: #adb5bd; margin-top: 10px;">
                                        <strong>Оборудование:</strong>
                                        <ul style="list-style: none; padding: 0;">
                                            @foreach($book->equipment as $equipment)
                                                <li>
                                                    {{ $equipment->name }}
                                                    ({{ $equipment->pivot->quantity }} шт.) —
                                                    {{ $equipment->pivot->hours }} ч
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <span class="booking-status {{ $book->status->cssClass() }}">{{ $book->status->label() }}</span>
                            </div>

                            @if($book->status !== \App\Enums\BookingStatus::CANCELLED)
                                <form method="POST" action="{{ route('book.cancel', $book->id) }}"
                                      style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="booking-cancel-btn">Отменить</button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p style="color: #adb5bd; font-style: italic;">У вас пока нет бронирований.</p>
                    @endforelse

                </div>
            </div>
        </div>
    </div>
@endsection
