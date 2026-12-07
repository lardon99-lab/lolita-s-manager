-- Base inicial de Lolita's Manager para phpMyAdmin.
-- Selecciona una base vacia antes de importar.
-- Incluye el esquema consolidado, roles, permisos y migraciones instaladas.
-- Crea el superusuario con un hash propio antes de iniciar el sistema.

SET NAMES utf8mb4;

-- Tablas

CREATE TABLE `abastecimientos` (
  `id_abastecimiento` bigint(20) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `idempotency_key` char(64) NOT NULL,
  `total_productos` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `total_unidades` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `observaciones` varchar(500) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `auditoria` (
  `id_auditoria` bigint(20) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `accion` varchar(80) NOT NULL,
  `entidad` varchar(80) NOT NULL,
  `entidad_id` bigint(20) DEFAULT NULL,
  `id_sucursal` int(11) DEFAULT NULL,
  `detalles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `direccion_ip` varchar(45) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  CHECK (json_valid(`detalles`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categorias` (
  `id_categoria` int(11) NOT NULL,
  `nombre_categoria` varchar(50) NOT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL,
  `nombre_completo` varchar(150) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `comprobantes_tarjeta` (
  `id_comprobante` bigint(20) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `terminal` varchar(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `fecha_operacion` date NOT NULL,
  `referencia` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `intento_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `solicitud_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `id_venta` int(11) DEFAULT NULL,
  `id_pago` bigint(20) DEFAULT NULL,
  CONSTRAINT `chk_comprobante_monto` CHECK (`monto` > 0),
  CONSTRAINT `chk_comprobante_origen` CHECK (`id_venta` IS NULL OR `id_pago` IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `comprobantes_transferencia` (
  `id_comprobante` bigint(20) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `referencia` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `intento_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `solicitud_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `id_venta` int(11) DEFAULT NULL,
  `id_pago` bigint(20) DEFAULT NULL,
  CONSTRAINT `chk_transferencia_monto` CHECK (`monto` > 0),
  CONSTRAINT `chk_transferencia_origen` CHECK (`id_venta` IS NULL OR `id_pago` IS NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `insumos` (
  `id_insumo` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `unidad_medida` varchar(20) NOT NULL DEFAULT 'unidad',
  `tipo_uso` enum('bebida','batido') NOT NULL,
  `stock_minimo` decimal(12,3) NOT NULL DEFAULT 10.000,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario` (
  `id_inventario` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `stock_actual` int(11) DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 5,
  `ultima_actualizacion` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `fecha_caducidad` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventario_insumos` (
  `id_inventario_insumo` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `id_insumo` int(11) NOT NULL,
  `stock_actual` decimal(12,3) NOT NULL DEFAULT 0.000,
  `stock_minimo` decimal(12,3) NOT NULL DEFAULT 10.000,
  `ultima_actualizacion` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  CONSTRAINT `chk_inventario_insumos_stock` CHECK (`stock_actual` >= 0 AND `stock_minimo` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jornadas_caja` (
  `id_caja` bigint(20) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `fecha_operativa` date NOT NULL,
  `estado` enum('Abierta','En conteo','Cerrada') NOT NULL DEFAULT 'Abierta',
  `abierto_por` int(11) NOT NULL,
  `fecha_apertura` datetime NOT NULL,
  `contado_por` int(11) DEFAULT NULL,
  `fecha_conteo` datetime DEFAULT NULL,
  `cerrado_por` int(11) DEFAULT NULL,
  `fecha_cierre` datetime DEFAULT NULL,
  `informe` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `recibido_por` int(11) DEFAULT NULL,
  `fecha_recepcion` datetime DEFAULT NULL,
  `monto_recibido` decimal(14,2) DEFAULT NULL,
  `nota_recepcion` varchar(500) DEFAULT NULL,
  CHECK (json_valid(`informe`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mermas` (
  `id_merma` int(11) NOT NULL,
  `id_inventario` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `motivo` varchar(255) NOT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mermas_caja` (
  `id_merma` int(11) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `motivo` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `id_sucursal` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  `id_caja` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `movimientos_insumos` (
  `id_movimiento` bigint(20) NOT NULL,
  `id_inventario_insumo` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo` enum('Inventario inicial','Abastecimiento','Merma','Venta','Reversion') NOT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `stock_anterior` decimal(12,3) NOT NULL,
  `stock_posterior` decimal(12,3) NOT NULL,
  `referencia_tipo` varchar(40) DEFAULT NULL,
  `referencia_id` bigint(20) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `movimientos_inventario` (
  `id_movimiento` bigint(20) NOT NULL,
  `id_inventario` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo` enum('Inventario inicial','Abastecimiento','Merma','Venta','Reversion') NOT NULL,
  `cantidad` int(11) NOT NULL,
  `stock_anterior` int(11) NOT NULL,
  `stock_posterior` int(11) NOT NULL,
  `referencia_tipo` varchar(40) DEFAULT NULL,
  `referencia_id` bigint(20) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pagos_pedido` (
  `id_pago` bigint(20) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `metodo_pago` enum('Efectivo','Transferencia','Tarjeta','Otro') NOT NULL,
  `referencia` varchar(120) DEFAULT NULL,
  `estado` enum('Aplicado','Anulado') NOT NULL DEFAULT 'Aplicado',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_caja` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedidos` (
  `id_pedido` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_registro` timestamp NULL DEFAULT current_timestamp(),
  `fecha_entregado` datetime DEFAULT NULL,
  `fecha_entrega` datetime NOT NULL,
  `estado` enum('Pendiente','Terminado','Entregado','Cancelado') NOT NULL DEFAULT 'Pendiente',
  `total_pedido` decimal(10,2) DEFAULT 0.00,
  `observaciones_generales` text DEFAULT NULL,
  `monto_abonado` decimal(10,2) DEFAULT 0.00,
  `saldo_pendiente` decimal(10,2) DEFAULT 0.00,
  `estado_pago` enum('Pendiente','Abonado','Pagado') DEFAULT 'Pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido_detalles` (
  `id_detalle` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `detalles_personalizacion` text DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido_detalle_diseno` (
  `id_diseno` bigint(20) NOT NULL,
  `id_detalle` int(11) NOT NULL,
  `color_descripcion` varchar(150) DEFAULT NULL,
  `frase` varchar(250) DEFAULT NULL,
  `instrucciones` varchar(1000) DEFAULT NULL,
  `recargo_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  `archivo_nombre_interno` varchar(80) DEFAULT NULL,
  `archivo_nombre_original` varchar(255) DEFAULT NULL,
  `archivo_mime` varchar(50) DEFAULT NULL,
  `archivo_tamano` int(10) UNSIGNED DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),
  CONSTRAINT `chk_pedido_detalle_diseno_recargo` CHECK (`recargo_unitario` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pedido_detalle_opciones` (
  `id_detalle_opcion` bigint(20) NOT NULL,
  `id_detalle` int(11) NOT NULL,
  `id_opcion` int(11) DEFAULT NULL,
  `grupo_nombre` varchar(50) NOT NULL,
  `opcion_nombre` varchar(80) NOT NULL,
  `recargo_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `chk_pedido_detalle_opciones_recargo` CHECK (`recargo_unitario` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permisos` (
  `id_permiso` int(11) NOT NULL,
  `codigo` varchar(80) NOT NULL,
  `descripcion` varchar(180) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personalizacion_grupos` (
  `id_grupo` int(11) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `nombre` varchar(50) NOT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personalizacion_opciones` (
  `id_opcion` int(11) NOT NULL,
  `id_grupo` int(11) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `productos` (
  `id_producto` int(11) NOT NULL,
  `id_categoria` int(11) DEFAULT NULL,
  `tipo_producto` enum('pastel','panaderia','bebida','batido') NOT NULL DEFAULT 'panaderia',
  `control_inventario` enum('producto','insumos','sin_control') NOT NULL DEFAULT 'producto',
  `disponible_venta_directa` tinyint(1) NOT NULL DEFAULT 1,
  `disponible_pedido` tinyint(1) NOT NULL DEFAULT 1,
  `nombre_producto` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio_base` decimal(10,2) NOT NULL,
  `imagen_url` varchar(255) DEFAULT NULL,
  `dias_vida_util` int(11) DEFAULT 0,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto_diseno_config` (
  `id_producto` int(11) NOT NULL,
  `permite_diseno` tinyint(1) NOT NULL DEFAULT 0,
  `permite_imagen` tinyint(1) NOT NULL DEFAULT 1,
  `recargo_diseno` decimal(10,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `chk_producto_diseno_recargo` CHECK (`recargo_diseno` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto_insumos` (
  `id_producto` int(11) NOT NULL,
  `id_insumo` int(11) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL DEFAULT 1.000,
  CONSTRAINT `chk_producto_insumos_cantidad` CHECK (`cantidad` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto_personalizacion_grupos` (
  `id_producto` int(11) NOT NULL,
  `id_grupo` int(11) NOT NULL,
  `minimo_selecciones` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `maximo_selecciones` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `selecciones_incluidas` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `recargo_seleccion_extra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `orden` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT `chk_producto_personalizacion_limites` CHECK (`maximo_selecciones` >= 1 AND `minimo_selecciones` <= `maximo_selecciones`),
  CONSTRAINT `chk_producto_personalizacion_incluidas` CHECK (`selecciones_incluidas` <= `maximo_selecciones`),
  CONSTRAINT `chk_producto_personalizacion_recargo_extra` CHECK (`recargo_seleccion_extra` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto_personalizacion_opciones` (
  `id_producto` int(11) NOT NULL,
  `id_opcion` int(11) NOT NULL,
  `recargo` decimal(10,2) NOT NULL DEFAULT 0.00,
  `predeterminada` tinyint(1) NOT NULL DEFAULT 0,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo',
  `orden` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT `chk_producto_personalizacion_recargo` CHECK (`recargo` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `producto_sucursales` (
  `id_producto` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `estado` enum('Activo','Inactivo') NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `nombre_rol` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rol_permisos` (
  `id_rol` int(11) NOT NULL,
  `id_permiso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `schema_migrations` (
  `migration` varchar(180) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sucursales` (
  `id_sucursal` int(11) NOT NULL,
  `nombre_sucursal` varchar(100) NOT NULL,
  `direccion` text DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `fecha_creacion` timestamp NULL DEFAULT current_timestamp(),
  `estado` enum('Activa','Inactiva') NOT NULL DEFAULT 'Activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL,
  `id_rol` int(11) NOT NULL,
  `id_sucursal` int(11) DEFAULT NULL,
  `nombre_usuario` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nombre_real` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `ultimo_login` datetime DEFAULT NULL,
  `estado_usuario` enum('Activo','Inactivo') DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `usuario_permisos` (
  `id_usuario` int(11) NOT NULL,
  `id_permiso` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `usuario_sucursales` (
  `id_usuario` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ventas` (
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `fecha_venta` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ventas_directas` (
  `id_venta` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `id_sucursal` int(11) NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `metodo_pago` enum('Efectivo','Transferencia','Tarjeta','Otro') NOT NULL DEFAULT 'Efectivo',
  `fecha_venta` timestamp NULL DEFAULT current_timestamp(),
  `id_caja` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `venta_items` (
  `id_item` int(11) NOT NULL,
  `id_venta` int(11) NOT NULL,
  `id_producto` int(11) NOT NULL,
  `cantidad` int(11) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `venta_item_opciones` (
  `id_item_opcion` bigint(20) NOT NULL,
  `id_item` int(11) NOT NULL,
  `id_opcion` int(11) DEFAULT NULL,
  `grupo_nombre` varchar(50) NOT NULL,
  `opcion_nombre` varchar(80) NOT NULL,
  `recargo_unitario` decimal(10,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT `chk_venta_item_opciones_recargo` CHECK (`recargo_unitario` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Claves, secuencias y relaciones

ALTER TABLE `abastecimientos`
  ADD PRIMARY KEY (`id_abastecimiento`),
  ADD UNIQUE KEY `uq_abastecimiento_usuario_idempotencia` (`id_usuario`,`idempotency_key`),
  ADD KEY `idx_abastecimientos_sucursal_fecha` (`id_sucursal`,`fecha_registro`);

ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `uq_categorias_nombre` (`nombre_categoria`);

ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD KEY `idx_clientes_estado_nombre` (`estado`,`nombre_completo`);

ALTER TABLE `comprobantes_tarjeta`
  ADD PRIMARY KEY (`id_comprobante`),
  ADD UNIQUE KEY `uq_comprobante_terminal` (`id_sucursal`,`terminal`,`fecha_operacion`,`referencia`),
  ADD UNIQUE KEY `uq_comprobante_intento` (`intento_hash`),
  ADD UNIQUE KEY `uq_comprobante_venta` (`id_venta`),
  ADD UNIQUE KEY `uq_comprobante_pago` (`id_pago`);

ALTER TABLE `comprobantes_transferencia`
  ADD PRIMARY KEY (`id_comprobante`),
  ADD UNIQUE KEY `uq_transferencia_sucursal_referencia` (`id_sucursal`,`referencia`),
  ADD UNIQUE KEY `uq_transferencia_intento` (`intento_hash`),
  ADD UNIQUE KEY `uq_transferencia_venta` (`id_venta`),
  ADD UNIQUE KEY `uq_transferencia_pago` (`id_pago`);

ALTER TABLE `insumos`
  ADD PRIMARY KEY (`id_insumo`),
  ADD UNIQUE KEY `uq_insumos_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_insumos_nombre` (`nombre`);

ALTER TABLE `inventario`
  ADD PRIMARY KEY (`id_inventario`),
  ADD UNIQUE KEY `uq_sucursal_producto_fecha` (`id_sucursal`,`id_producto`,`fecha_caducidad`),
  ADD KEY `id_producto` (`id_producto`),
  ADD KEY `idx_fk_sucursal` (`id_sucursal`),
  ADD KEY `idx_inventario_sucursal_caducidad` (`id_sucursal`,`fecha_caducidad`);

ALTER TABLE `inventario_insumos`
  ADD PRIMARY KEY (`id_inventario_insumo`),
  ADD UNIQUE KEY `uq_inventario_insumo_sucursal` (`id_sucursal`,`id_insumo`),
  ADD KEY `idx_inventario_insumos_alertas` (`id_sucursal`,`stock_actual`,`stock_minimo`),
  ADD KEY `fk_inventario_insumos_insumo` (`id_insumo`);

ALTER TABLE `mermas`
  ADD PRIMARY KEY (`id_merma`),
  ADD KEY `id_inventario` (`id_inventario`),
  ADD KEY `id_usuario` (`id_usuario`);

ALTER TABLE `mermas_caja`
  ADD PRIMARY KEY (`id_merma`),
  ADD KEY `idx_mermas_caja_sucursal_fecha` (`id_sucursal`,`fecha_registro`),
  ADD KEY `idx_mermas_caja_usuario` (`id_usuario`),
  ADD KEY `fk_gasto_jornada_caja` (`id_caja`);

ALTER TABLE `movimientos_insumos`
  ADD PRIMARY KEY (`id_movimiento`),
  ADD KEY `idx_movimientos_insumos_fecha` (`id_inventario_insumo`,`fecha_registro`),
  ADD KEY `idx_movimientos_insumos_usuario` (`id_usuario`);

ALTER TABLE `movimientos_inventario`
  ADD PRIMARY KEY (`id_movimiento`),
  ADD KEY `idx_movimientos_inventario_fecha` (`id_inventario`,`fecha_registro`),
  ADD KEY `idx_movimientos_usuario` (`id_usuario`);

ALTER TABLE `pagos_pedido`
  ADD PRIMARY KEY (`id_pago`),
  ADD KEY `idx_pagos_pedido_fecha` (`id_pedido`,`fecha_registro`),
  ADD KEY `fk_pagos_usuario` (`id_usuario`),
  ADD KEY `fk_pago_jornada_caja` (`id_caja`);

ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id_pedido`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `idx_pedidos_sucursal_estado_entrega` (`id_sucursal`,`estado`,`fecha_entrega`),
  ADD KEY `idx_pedidos_sucursal_registro` (`id_sucursal`,`fecha_registro`),
  ADD KEY `idx_pedidos_estado_sucursal_entregado` (`estado`,`id_sucursal`,`fecha_entregado`);

ALTER TABLE `pedido_detalles`
  ADD PRIMARY KEY (`id_detalle`),
  ADD KEY `id_pedido` (`id_pedido`),
  ADD KEY `id_producto` (`id_producto`);

ALTER TABLE `pedido_detalle_diseno`
  ADD PRIMARY KEY (`id_diseno`),
  ADD UNIQUE KEY `uq_pedido_detalle_diseno_detalle` (`id_detalle`);

ALTER TABLE `pedido_detalle_opciones`
  ADD PRIMARY KEY (`id_detalle_opcion`),
  ADD KEY `idx_pedido_detalle_opciones_detalle` (`id_detalle`),
  ADD KEY `fk_pedido_detalle_opciones_opcion` (`id_opcion`);

ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id_permiso`),
  ADD UNIQUE KEY `uq_permisos_codigo` (`codigo`);

ALTER TABLE `personalizacion_grupos`
  ADD PRIMARY KEY (`id_grupo`),
  ADD UNIQUE KEY `uq_personalizacion_grupos_nombre` (`nombre`),
  ADD UNIQUE KEY `uq_personalizacion_grupos_codigo` (`codigo`);

ALTER TABLE `personalizacion_opciones`
  ADD PRIMARY KEY (`id_opcion`),
  ADD UNIQUE KEY `uq_personalizacion_opcion_grupo_nombre` (`id_grupo`,`nombre`);

ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`),
  ADD KEY `id_categoria` (`id_categoria`),
  ADD KEY `idx_productos_estado_nombre` (`estado`,`nombre_producto`);

ALTER TABLE `producto_diseno_config`
  ADD PRIMARY KEY (`id_producto`);

ALTER TABLE `producto_insumos`
  ADD PRIMARY KEY (`id_producto`,`id_insumo`),
  ADD KEY `idx_producto_insumos_insumo` (`id_insumo`);

ALTER TABLE `producto_personalizacion_grupos`
  ADD PRIMARY KEY (`id_producto`,`id_grupo`),
  ADD KEY `fk_producto_personalizacion_grupo_grupo` (`id_grupo`);

ALTER TABLE `producto_personalizacion_opciones`
  ADD PRIMARY KEY (`id_producto`,`id_opcion`),
  ADD KEY `idx_producto_opciones_estado` (`id_producto`,`estado`,`orden`),
  ADD KEY `fk_producto_personalizacion_opcion_opcion` (`id_opcion`);

ALTER TABLE `producto_sucursales`
  ADD PRIMARY KEY (`id_producto`,`id_sucursal`),
  ADD KEY `idx_producto_sucursales_sucursal` (`id_sucursal`,`estado`);

ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_roles_codigo` (`codigo`),
  ADD UNIQUE KEY `uq_roles_nombre` (`nombre_rol`);

ALTER TABLE `rol_permisos`
  ADD PRIMARY KEY (`id_rol`,`id_permiso`),
  ADD KEY `fk_rol_permisos_permiso` (`id_permiso`);

ALTER TABLE `schema_migrations`
  ADD PRIMARY KEY (`migration`);

ALTER TABLE `sucursales`
  ADD PRIMARY KEY (`id_sucursal`),
  ADD UNIQUE KEY `uq_sucursales_nombre` (`nombre_sucursal`);

ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `nombre_usuario` (`nombre_usuario`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `id_rol` (`id_rol`),
  ADD KEY `id_sucursal` (`id_sucursal`);

ALTER TABLE `usuario_permisos`
  ADD PRIMARY KEY (`id_usuario`,`id_permiso`),
  ADD KEY `fk_usuario_permisos_permiso` (`id_permiso`);

ALTER TABLE `usuario_sucursales`
  ADD PRIMARY KEY (`id_usuario`,`id_sucursal`),
  ADD KEY `id_sucursal` (`id_sucursal`);

ALTER TABLE `ventas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `fk_venta_producto` (`id_producto`),
  ADD KEY `fk_venta_usuario` (`id_usuario`),
  ADD KEY `fk_venta_sucursal` (`id_sucursal`);

ALTER TABLE `ventas_directas`
  ADD PRIMARY KEY (`id_venta`),
  ADD KEY `id_usuario` (`id_usuario`),
  ADD KEY `idx_ventas_sucursal_fecha` (`id_sucursal`,`fecha_venta`),
  ADD KEY `fk_venta_jornada_caja` (`id_caja`);

ALTER TABLE `venta_items`
  ADD PRIMARY KEY (`id_item`),
  ADD KEY `id_venta` (`id_venta`),
  ADD KEY `id_producto` (`id_producto`);

ALTER TABLE `venta_item_opciones`
  ADD PRIMARY KEY (`id_item_opcion`),
  ADD KEY `idx_venta_item_opciones_item` (`id_item`),
  ADD KEY `fk_venta_item_opciones_opcion` (`id_opcion`);

ALTER TABLE `auditoria`
  ADD PRIMARY KEY (`id_auditoria`),
  ADD KEY `idx_auditoria_entidad` (`entidad`, `entidad_id`, `fecha_registro`),
  ADD KEY `idx_auditoria_usuario_fecha` (`id_usuario`, `fecha_registro`),
  ADD KEY `fk_auditoria_sucursal` (`id_sucursal`);

ALTER TABLE `jornadas_caja`
  ADD PRIMARY KEY (`id_caja`),
  ADD KEY `idx_caja_sucursal_fecha` (`id_sucursal`, `fecha_operativa`, `id_caja`);

ALTER TABLE `abastecimientos`
  MODIFY `id_abastecimiento` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `auditoria`
  MODIFY `id_auditoria` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `categorias`
  MODIFY `id_categoria` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `clientes`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `comprobantes_tarjeta`
  MODIFY `id_comprobante` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `comprobantes_transferencia`
  MODIFY `id_comprobante` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `insumos`
  MODIFY `id_insumo` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `inventario`
  MODIFY `id_inventario` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `inventario_insumos`
  MODIFY `id_inventario_insumo` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `jornadas_caja`
  MODIFY `id_caja` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `mermas`
  MODIFY `id_merma` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `mermas_caja`
  MODIFY `id_merma` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `movimientos_insumos`
  MODIFY `id_movimiento` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `movimientos_inventario`
  MODIFY `id_movimiento` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pagos_pedido`
  MODIFY `id_pago` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pedidos`
  MODIFY `id_pedido` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pedido_detalles`
  MODIFY `id_detalle` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pedido_detalle_diseno`
  MODIFY `id_diseno` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `pedido_detalle_opciones`
  MODIFY `id_detalle_opcion` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `permisos`
  MODIFY `id_permiso` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `personalizacion_grupos`
  MODIFY `id_grupo` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `personalizacion_opciones`
  MODIFY `id_opcion` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `productos`
  MODIFY `id_producto` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `sucursales`
  MODIFY `id_sucursal` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ventas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `ventas_directas`
  MODIFY `id_venta` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `venta_items`
  MODIFY `id_item` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `venta_item_opciones`
  MODIFY `id_item_opcion` bigint(20) NOT NULL AUTO_INCREMENT;

ALTER TABLE `abastecimientos`
  ADD CONSTRAINT `fk_abastecimientos_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `fk_abastecimientos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `comprobantes_tarjeta`
  ADD CONSTRAINT `fk_comprobante_pago` FOREIGN KEY (`id_pago`) REFERENCES `pagos_pedido` (`id_pago`),
  ADD CONSTRAINT `fk_comprobante_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `fk_comprobante_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas_directas` (`id_venta`);

ALTER TABLE `comprobantes_transferencia`
  ADD CONSTRAINT `fk_transferencia_pago` FOREIGN KEY (`id_pago`) REFERENCES `pagos_pedido` (`id_pago`),
  ADD CONSTRAINT `fk_transferencia_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `fk_transferencia_venta` FOREIGN KEY (`id_venta`) REFERENCES `ventas_directas` (`id_venta`);

ALTER TABLE `inventario`
  ADD CONSTRAINT `inventario_ibfk_1` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventario_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

ALTER TABLE `inventario_insumos`
  ADD CONSTRAINT `fk_inventario_insumos_insumo` FOREIGN KEY (`id_insumo`) REFERENCES `insumos` (`id_insumo`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inventario_insumos_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON DELETE CASCADE;

ALTER TABLE `mermas`
  ADD CONSTRAINT `mermas_ibfk_1` FOREIGN KEY (`id_inventario`) REFERENCES `inventario` (`id_inventario`) ON DELETE CASCADE,
  ADD CONSTRAINT `mermas_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `mermas_caja`
  ADD CONSTRAINT `fk_gasto_jornada_caja` FOREIGN KEY (`id_caja`) REFERENCES `jornadas_caja` (`id_caja`),
  ADD CONSTRAINT `fk_mermas_caja_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `fk_mermas_caja_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `movimientos_insumos`
  ADD CONSTRAINT `fk_movimientos_insumos_inventario` FOREIGN KEY (`id_inventario_insumo`) REFERENCES `inventario_insumos` (`id_inventario_insumo`),
  ADD CONSTRAINT `fk_movimientos_insumos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `movimientos_inventario`
  ADD CONSTRAINT `fk_movimientos_inventario` FOREIGN KEY (`id_inventario`) REFERENCES `inventario` (`id_inventario`),
  ADD CONSTRAINT `fk_movimientos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `pagos_pedido`
  ADD CONSTRAINT `fk_pago_jornada_caja` FOREIGN KEY (`id_caja`) REFERENCES `jornadas_caja` (`id_caja`),
  ADD CONSTRAINT `fk_pagos_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`),
  ADD CONSTRAINT `fk_pagos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `pedidos`
  ADD CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  ADD CONSTRAINT `pedidos_ibfk_2` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `pedidos_ibfk_3` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `pedido_detalles`
  ADD CONSTRAINT `pedido_detalles_ibfk_1` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`) ON DELETE CASCADE,
  ADD CONSTRAINT `pedido_detalles_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`);

ALTER TABLE `pedido_detalle_diseno`
  ADD CONSTRAINT `fk_pedido_detalle_diseno_detalle` FOREIGN KEY (`id_detalle`) REFERENCES `pedido_detalles` (`id_detalle`) ON DELETE CASCADE;

ALTER TABLE `pedido_detalle_opciones`
  ADD CONSTRAINT `fk_pedido_detalle_opciones_detalle` FOREIGN KEY (`id_detalle`) REFERENCES `pedido_detalles` (`id_detalle`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pedido_detalle_opciones_opcion` FOREIGN KEY (`id_opcion`) REFERENCES `personalizacion_opciones` (`id_opcion`) ON DELETE SET NULL;

ALTER TABLE `personalizacion_opciones`
  ADD CONSTRAINT `fk_personalizacion_opcion_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `personalizacion_grupos` (`id_grupo`);

ALTER TABLE `productos`
  ADD CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON DELETE SET NULL;

ALTER TABLE `producto_diseno_config`
  ADD CONSTRAINT `fk_producto_diseno_config_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

ALTER TABLE `producto_insumos`
  ADD CONSTRAINT `fk_producto_insumos_insumo` FOREIGN KEY (`id_insumo`) REFERENCES `insumos` (`id_insumo`),
  ADD CONSTRAINT `fk_producto_insumos_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

ALTER TABLE `producto_personalizacion_grupos`
  ADD CONSTRAINT `fk_producto_personalizacion_grupo_grupo` FOREIGN KEY (`id_grupo`) REFERENCES `personalizacion_grupos` (`id_grupo`),
  ADD CONSTRAINT `fk_producto_personalizacion_grupo_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

ALTER TABLE `producto_personalizacion_opciones`
  ADD CONSTRAINT `fk_producto_personalizacion_opcion_opcion` FOREIGN KEY (`id_opcion`) REFERENCES `personalizacion_opciones` (`id_opcion`),
  ADD CONSTRAINT `fk_producto_personalizacion_opcion_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE;

ALTER TABLE `producto_sucursales`
  ADD CONSTRAINT `fk_producto_sucursales_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_producto_sucursales_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON DELETE CASCADE;

ALTER TABLE `rol_permisos`
  ADD CONSTRAINT `fk_rol_permisos_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`),
  ADD CONSTRAINT `fk_rol_permisos_rol` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`);

ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id_rol`),
  ADD CONSTRAINT `usuarios_ibfk_2` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`);

ALTER TABLE `usuario_permisos`
  ADD CONSTRAINT `fk_usuario_permisos_permiso` FOREIGN KEY (`id_permiso`) REFERENCES `permisos` (`id_permiso`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_usuario_permisos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE;

ALTER TABLE `usuario_sucursales`
  ADD CONSTRAINT `usuario_sucursales_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE,
  ADD CONSTRAINT `usuario_sucursales_ibfk_2` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON DELETE CASCADE;

ALTER TABLE `ventas`
  ADD CONSTRAINT `fk_venta_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`),
  ADD CONSTRAINT `fk_venta_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `fk_venta_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`);

ALTER TABLE `ventas_directas`
  ADD CONSTRAINT `fk_venta_jornada_caja` FOREIGN KEY (`id_caja`) REFERENCES `jornadas_caja` (`id_caja`),
  ADD CONSTRAINT `ventas_directas_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `ventas_directas_ibfk_2` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`);

ALTER TABLE `venta_items`
  ADD CONSTRAINT `venta_items_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas_directas` (`id_venta`) ON DELETE CASCADE,
  ADD CONSTRAINT `venta_items_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`);

ALTER TABLE `venta_item_opciones`
  ADD CONSTRAINT `fk_venta_item_opciones_item` FOREIGN KEY (`id_item`) REFERENCES `venta_items` (`id_item`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_venta_item_opciones_opcion` FOREIGN KEY (`id_opcion`) REFERENCES `personalizacion_opciones` (`id_opcion`) ON DELETE SET NULL;

ALTER TABLE `auditoria`
  ADD CONSTRAINT `fk_auditoria_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_auditoria_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL;

ALTER TABLE `jornadas_caja`
  ADD CONSTRAINT `fk_jornada_caja_sucursal` FOREIGN KEY (`id_sucursal`) REFERENCES `sucursales` (`id_sucursal`),
  ADD CONSTRAINT `fk_jornada_caja_apertura` FOREIGN KEY (`abierto_por`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `fk_jornada_caja_conteo` FOREIGN KEY (`contado_por`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `fk_jornada_caja_cierre` FOREIGN KEY (`cerrado_por`) REFERENCES `usuarios` (`id_usuario`),
  ADD CONSTRAINT `fk_jornada_caja_recepcion` FOREIGN KEY (`recibido_por`) REFERENCES `usuarios` (`id_usuario`);

-- Configuracion inicial

START TRANSACTION;

INSERT INTO `roles` (`id_rol`, `codigo`, `nombre_rol`) VALUES
(1, 'ADMIN_SUCURSAL', 'Administrador de sucursal'),
(2, 'EMPLEADO', 'Empleado'),
(3, 'SUPERADMIN', 'Superusuario'),
(4, 'PROPIETARIO', 'Propietario');

INSERT INTO `permisos` (`id_permiso`, `codigo`, `descripcion`) VALUES
(1, 'inventory.view', 'Consultar inventario de sucursales asignadas'),
(2, 'inventory.view_all', 'Consultar inventario de todas las sucursales'),
(3, 'inventory.adjust', 'Registrar abastecimientos de inventario'),
(4, 'products.manage', 'Crear y editar productos'),
(5, 'orders.view', 'Consultar pedidos'),
(6, 'orders.create', 'Crear pedidos'),
(7, 'orders.update', 'Actualizar pedidos y sus estados'),
(8, 'sales.view', 'Consultar ventas y caja'),
(9, 'sales.create', 'Registrar ventas directas'),
(10, 'sales.void', 'Anular ventas mediante movimientos compensatorios'),
(11, 'reports.view', 'Consultar y exportar reportes'),
(12, 'users.manage', 'Administrar usuarios autorizados'),
(13, 'branches.manage', 'Administrar sucursales'),
(14, 'clients.manage', 'Crear, editar y desactivar clientes'),
(15, 'categories.manage', 'Crear, editar y desactivar categorias globales'),
(16, 'cash.adjust', 'Registrar salidas y ajustes de caja'),
(17, 'inventory.waste', 'Registrar mermas de inventario en sucursales asignadas'),
(18, 'orders.finish', 'Marcar pedidos pendientes como terminados'),
(19, 'orders.deliver', 'Entregar pedidos terminados y cobrar saldos');

INSERT INTO `rol_permisos` (`id_rol`, `id_permiso`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(3, 2),
(1, 3),
(3, 3),
(1, 4),
(3, 4),
(1, 5),
(2, 5),
(3, 5),
(4, 5),
(1, 6),
(2, 6),
(3, 6),
(3, 7),
(1, 8),
(2, 8),
(3, 8),
(4, 8),
(1, 9),
(2, 9),
(3, 9),
(3, 10),
(1, 11),
(2, 11),
(3, 11),
(4, 11),
(1, 12),
(3, 12),
(3, 13),
(1, 14),
(3, 14),
(3, 15),
(1, 16),
(2, 16),
(3, 16),
(1, 17),
(2, 17),
(3, 17),
(1, 18),
(3, 18),
(2, 19),
(3, 19);

-- La estructura consolidada ya incluye los cambios de estas migraciones.

INSERT INTO `schema_migrations` (`migration`) VALUES
('202609121000_access_control_and_audit.sql'),
('202609121200_customer_permissions.sql'),
('202609121300_category_permissions.sql'),
('202609121400_cash_permissions.sql'),
('202609191000_product_customizations.sql'),
('202609201000_cake_design_and_product_type.sql'),
('202609201100_default_cake_flavor.sql'),
('202609201200_inventory_restock_receipts.sql'),
('202609211200_restrict_employee_inventory_adjust.sql'),
('202609231000_employee_operations_and_order_states.sql'),
('202609241000_shared_supplies_and_direct_sale_options.sql'),
('202609251000_add_16oz_cup_supply.sql'),
('202609271000_add_granita_cup_supply.sql'),
('202609301000_supply_catalog_crud.sql'),
('202611231000_order_delivery_timestamp.sql'),
('202611241000_manual_card_payments.sql'),
('202611251000_cash_closing.sql'),
('202611261000_cash_reopening.sql'),
('202611261100_bank_transfer_receipts.sql');

COMMIT;
