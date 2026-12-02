CREATE TABLE IF NOT EXISTS torneos (
    idTorneo INTEGER PRIMARY KEY AUTOINCREMENT,
    nombreTorneo TEXT NOT NULL,
    videojuego TEXT NOT NULL,
    modalidad TEXT NOT NULL CHECK (modalidad IN ('Individual','Por equipos')),
    fechaInicio TEXT NOT NULL,
    cupoMaximo INTEGER NOT NULL CHECK (cupoMaximo > 0),
    tamanoEquipo INTEGER NOT NULL,
    estado TEXT NOT NULL DEFAULT 'Proximo' CHECK (estado IN ('Proximo','Abierto','En curso','Finalizado','Cancelado')),
    activo INTEGER NOT NULL DEFAULT 1
);
