<section class="login-card">
    <div class="login-brand"><small>Fábrica</small><h1>Baresi</h1></div>
    <p>Pedidos, producción, stock y entregas en un mismo circuito.</p>
    <?php if ($error): ?><div class="flash error"><?= h($error) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
        <?= csrf_field() ?>
        <label>Correo<input name="email" type="email" autocomplete="username" required autofocus></label>
        <label>Contraseña<input name="password" type="password" autocomplete="current-password" required></label>
        <button>Ingresar</button>
    </form>
</section>

