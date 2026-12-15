// Base de datos SIGECFIS
db = db.getSiblingDB("sigecfis");

// Crear colecciones del sistema
const colecciones = [
    "usuarios",
    "clientes",
    "proyectos",
    "costos",
    "anticipos",
    "facturas",
    "cotizaciones",
    "movimientos_proyecto",
    "auditorias",
    "personal_access_tokens"
];

colecciones.forEach((nombre) => {
    if (!db.getCollectionNames().includes(nombre)) {
        db.createCollection(nombre);
        print("Colección creada: " + nombre);
    } else {
        print("La colección ya existe: " + nombre);
    }
});

print("Inicialización de SIGECFIS completada.");
