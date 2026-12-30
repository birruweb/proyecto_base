<?php

use Illuminate\Support\Facades\Route;

// La raíz manda al panel. Si el proyecto lleva sitio público, cambia esta ruta.
Route::redirect('/', '/admin');
