import { setFormMode } from '@hotwired/turbo';
import './stimulus_bootstrap.js';
import './styles/app.css';
import './styles/auth.css';
import './styles/auth-animated.css';
import './styles/dashboard.css';
import './styles/menu-futuristic.css';
import './styles/finance-charts.css';
import './styles/budgets.css';
import './styles/theme.css';
import './styles/safe-area.css';
import './offline.js';

// Los formularios de esta app son server-rendered: devuelven el mismo HTML con
// errores de validación y status 200. Turbo 8 exige un redirect (3xx) para
// formularios interceptados y descarta esas respuestas, por lo que el usuario
// ve el formulario "sin pasar nada". Turbo sigue activo para navegación de
// enlaces; los formularios van al navegador y muestran sus errores.
setFormMode('optin');
