/**
 * inactividad.js — RiAlto
 * Cierra sesión automáticamente tras 3 min de inactividad.
 * Muestra aviso a los 2 min 30 seg (30 seg de margen).
 *
 * Uso: <script src="../inactividad.js"></script>
 * Requiere: logout.php en la raíz del proyecto
 */

(function () {
    const TIMEOUT_MS  = 3 * 60 * 1000;       // 3 minutos total
    const WARNING_MS  = 2.5 * 60 * 1000;     // aviso a los 2 min 30 seg

    // Detecta automáticamente la carpeta raíz del proyecto
    const LOGOUT_URL = (function() {
        const parts = window.location.pathname.split('/');
        // parts[1] = nombre de la carpeta en htdocs (ej: 'CURSO')
        return window.location.origin + '/' + parts[1] + '/logout.php';
    })();

    let timerLogout, timerWarning;
    let modalVisible = false;

    /* ── Crear el modal de aviso ── */
    const modal = document.createElement('div');
    modal.id = 'inactividad-modal';
    modal.innerHTML = `
        <div id="inactividad-overlay"></div>
        <div id="inactividad-box">
            <div id="inactividad-icon">⏱️</div>
            <h3 id="inactividad-title">¿Sigues ahí?</h3>
            <p id="inactividad-text">Tu sesión se cerrará por inactividad en <strong id="inactividad-count">30</strong> segundos.</p>
            <button id="inactividad-btn">Seguir conectado</button>
        </div>
    `;
    document.body.appendChild(modal);

    /* ── Estilos del modal ── */
    const style = document.createElement('style');
    style.textContent = `
        #inactividad-modal {
            display: none;
            position: fixed; inset: 0; z-index: 99999;
        }

        #inactividad-overlay {
            position: absolute; inset: 0;
            background: rgba(0,0,0,0.55);
            backdrop-filter: blur(3px);
        }

        #inactividad-box {
            position: absolute;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            border-radius: 16px;
            padding: 36px 40px;
            text-align: center;
            width: 340px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.2);
            animation: inaSlide 0.25s ease;
        }

        @keyframes inaSlide {
            from { opacity:0; transform:translate(-50%,-56%); }
            to   { opacity:1; transform:translate(-50%,-50%); }
        }

        #inactividad-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }

        #inactividad-title {
            font-size: 18px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 10px;
            font-family: 'Inter', 'DM Sans', sans-serif;
        }

        #inactividad-text {
            font-size: 14px;
            color: #6B7280;
            line-height: 1.6;
            margin-bottom: 24px;
            font-family: 'Inter', 'DM Sans', sans-serif;
        }

        #inactividad-count {
            color: #EF4444;
            font-size: 16px;
        }

        #inactividad-btn {
            background: #111827;
            color: #fff;
            border: none;
            border-radius: 9px;
            padding: 12px 28px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Inter', 'DM Sans', sans-serif;
            transition: background 0.15s, transform 0.15s;
            width: 100%;
        }

        #inactividad-btn:hover {
            background: #000;
            transform: translateY(-1px);
        }

        /* Barra de progreso */
        #inactividad-box::after {
            content: '';
            display: block;
            height: 3px;
            background: #EF4444;
            border-radius: 0 0 4px 4px;
            position: absolute;
            bottom: 0; left: 0;
            width: var(--ina-progress, 100%);
            transition: width 1s linear;
        }
    `;
    document.head.appendChild(style);

    /* ── Lógica del contador ── */
    let countDown = 30;
    let countInterval;

    function mostrarAviso() {
        modalVisible = true;
        countDown = 30;
        modal.style.display = 'block';
        updateCount();

        countInterval = setInterval(() => {
            countDown--;
            updateCount();
            // Barra de progreso
            modal.querySelector('#inactividad-box').style.setProperty('--ina-progress', (countDown / 30 * 100) + '%');
            if (countDown <= 0) cerrarSesion();
        }, 1000);
    }

    function updateCount() {
        document.getElementById('inactividad-count').textContent = countDown;
    }

    function ocultarAviso() {
        modalVisible = false;
        modal.style.display = 'none';
        clearInterval(countInterval);
        countDown = 30;
        document.getElementById('inactividad-box').style.setProperty('--ina-progress', '100%');
    }

    function cerrarSesion() {
        clearInterval(countInterval);
        clearTimeout(timerLogout);
        clearTimeout(timerWarning);

        // POST a logout para destruir sesión en servidor
        const f = document.createElement('form');
        f.method = 'POST';
        f.action = LOGOUT_URL;

        // Pasar csrf_token si existe en la página
        const csrf = document.querySelector('input[name="csrf_token"]');
        if (csrf) {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'csrf_token'; h.value = csrf.value;
            f.appendChild(h);
        }

        const btn = document.createElement('input');
        btn.type = 'hidden'; btn.name = 'cerrar_sesion'; btn.value = '1';
        f.appendChild(btn);

        document.body.appendChild(f);
        f.submit();
    }

    /* ── Reiniciar timers al detectar actividad ── */
    function resetTimers() {
        if (modalVisible) return; // si el modal está abierto, no resetear
        clearTimeout(timerWarning);
        clearTimeout(timerLogout);

        timerWarning = setTimeout(mostrarAviso, WARNING_MS);
        timerLogout  = setTimeout(cerrarSesion, TIMEOUT_MS);
    }

    /* ── Botón "Seguir conectado" ── */
    document.getElementById('inactividad-btn').addEventListener('click', function () {
        ocultarAviso();
        resetTimers();
    });

    /* ── Eventos de actividad del usuario ── */
    ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'click'].forEach(ev => {
        document.addEventListener(ev, resetTimers, { passive: true });
    });

    /* ── Arrancar ── */
    resetTimers();

})();