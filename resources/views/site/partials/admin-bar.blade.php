{{--
    Трака на врху сајта за пријављене кориснике CMS-а.
    Странице додају своје линкове са @push('admin-links') (нпр. „Уреди овај чланак“).
--}}
<div class="admin-bar">
    <div class="container admin-bar-inner">
        <span class="admin-bar-user">Пријављени сте као {{ auth()->user()->full_name }}</span>

        @stack('admin-links')

        <a href="{{ url('/admin') }}">Отвори панел</a>

        <form method="post" action="{{ route('filament.admin.auth.logout') }}">
            @csrf
            <button type="submit">Одјави се</button>
        </form>
    </div>
</div>
