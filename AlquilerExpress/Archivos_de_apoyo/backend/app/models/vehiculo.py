# AlquilerExpress | vehiculo
# Versión: 1.0.0.0
# Autor: Ing. Jennifer Amalia Solano Rodriguez
# Cuenta: 20241000883
# Función: Modelo de vehículo y validación de sus propiedades.

import re


class Vehiculo:
    """Vehículo individual de alquiler: placa única, sin stock de modelos."""

    def __init__(self, id: int, marca: str, modelo: str, anio: int,
                 categoria: str, precio_dia: float, disponible: bool = True,
                 ubicacion: str = "Tegucigalpa", imagen: str = "",
                 capacidad_personas: int = 5, placa: str = "",
                 estado: str | None = None, descripcion: str = ""):
        if not str(marca).strip() or not str(modelo).strip() or not str(categoria).strip():
            raise ValueError("Marca, modelo y categoría son obligatorios")
        if not 1950 <= int(anio) <= 2100:
            raise ValueError("El año debe estar entre 1950 y 2100")
        if float(precio_dia) <= 0:
            raise ValueError("El precio por día debe ser mayor que cero")
        if not 2 <= int(capacidad_personas) <= 18:
            raise ValueError("La capacidad debe estar entre 2 y 18 personas")
        if imagen and not str(imagen).lower().startswith(("https://", "http://")):
            raise ValueError("La imagen debe ser una URL http o https")

        placa = re.sub(r"\s+", "", str(placa).strip().upper())
        # Se permite placa vacía al leer un registro antiguo para poder editarlo.
        if placa and not re.fullmatch(r"[A-Z0-9][A-Z0-9-]{2,15}", placa):
            raise ValueError("La placa debe contener entre 3 y 16 caracteres: letras, números o guiones")
        estado = str(estado or ("disponible" if disponible else "fuera_servicio"))
        if estado not in {"disponible", "alquilado", "fuera_servicio"}:
            raise ValueError("Estado de vehículo no válido")
        self.id = int(id)
        self.placa = placa
        self.marca = str(marca).strip()
        self.modelo = str(modelo).strip()
        self.anio = int(anio)
        self.categoria = str(categoria).strip()
        self.__precio_dia = round(float(precio_dia), 2)
        self.estado = estado
        self.ubicacion = str(ubicacion).strip() or "Tegucigalpa"
        self.imagen = str(imagen).strip()
        self.capacidad_personas = int(capacidad_personas)
        self.descripcion = str(descripcion or "").strip()
        if len(self.descripcion) > 240:
            raise ValueError("La descripción no puede superar los 240 caracteres")

    @property
    def precio_dia(self) -> float:
        return self.__precio_dia

    @precio_dia.setter
    def precio_dia(self, nuevo_precio: float) -> None:
        if nuevo_precio <= 0:
            raise ValueError("El precio por día debe ser mayor que cero")
        self.__precio_dia = round(float(nuevo_precio), 2)

    @property
    def disponible(self) -> bool:
        return self.estado == "disponible"

    def marcar_no_disponible(self) -> None:
        self.estado = "fuera_servicio"

    def marcar_disponible(self) -> None:
        self.estado = "disponible"

    def calcular_costo_alquiler(self, dias: int) -> float:
        if dias <= 0:
            raise ValueError("La cantidad de días debe ser mayor que cero")
        return round(self.__precio_dia * dias, 2)

    def to_dict(self) -> dict:
        return {
            "id": self.id,
            "placa": self.placa,
            "marca": self.marca,
            "modelo": self.modelo,
            "anio": self.anio,
            "categoria": self.categoria,
            "precio_dia": self.__precio_dia,
            "estado": self.estado,
            "disponible": self.disponible,
            "ubicacion": self.ubicacion,
            "imagen": self.imagen,
            "capacidad_personas": self.capacidad_personas,
            "descripcion": self.descripcion,
        }
