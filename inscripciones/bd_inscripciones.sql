CREATE TABLE IF NOT EXISTS inscripciones (
    idInscripcion INTEGER PRIMARY KEY AUTOINCREMENT,
    idTorneo INTEGER NOT NULL,
    idJugador INTEGER,
    idEquipo INTEGER,
    nombreTorneo TEXT NOT NULL,
    participante TEXT NOT NULL,
    plantilla TEXT NOT NULL,
    notas TEXT NOT NULL DEFAULT '',
    estado TEXT NOT NULL DEFAULT 'Confirmada' CHECK (estado IN ('Confirmada','Cancelada')),
    fechaRegistro TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((idJugador IS NULL) <> (idEquipo IS NULL))
);
CREATE UNIQUE INDEX IF NOT EXISTS jugador_unico ON inscripciones (idTorneo,idJugador) WHERE estado='Confirmada';
CREATE UNIQUE INDEX IF NOT EXISTS equipo_unico ON inscripciones (idTorneo,idEquipo) WHERE estado='Confirmada';
CREATE TABLE IF NOT EXISTS ocupaciones (
    idTorneo INTEGER NOT NULL,
    idJugador INTEGER NOT NULL,
    idInscripcion INTEGER NOT NULL REFERENCES inscripciones(idInscripcion) ON DELETE CASCADE,
    PRIMARY KEY (idTorneo, idJugador)
);
