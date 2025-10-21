-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 22-10-2025 a las 00:23:45
-- Versión del servidor: 10.4.28-MariaDB
-- Versión de PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sv_db`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calendario`
--

CREATE TABLE `calendario` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `tipo_trabajo` enum('Instalación','Mantenimiento','Reparación','Limpieza','Inspección','Diagnóstico','Otros') DEFAULT 'Mantenimiento',
  `fecha_trabajo` date DEFAULT NULL,
  `hora_inicio` time DEFAULT '08:00:00',
  `lugar` text DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `herramientas_llevar` text DEFAULT NULL,
  `recursos_necesarios` text DEFAULT NULL,
  `estado` enum('pendiente','en_proceso','completado','cancelado') DEFAULT 'pendiente',
  `notas` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `calendario`
--

INSERT INTO `calendario` (`id`, `cliente_id`, `tipo_trabajo`, `fecha_trabajo`, `hora_inicio`, `lugar`, `descripcion`, `herramientas_llevar`, `recursos_necesarios`, `estado`, `notas`, `usuario_id`, `fecha_creacion`) VALUES
(1, 2, 'Mantenimiento', '2025-06-27', '08:00:00', 'ph metro view', 'mttos', 'escalera tobo', '', 'pendiente', '', 1, '2025-06-13 12:54:38'),
(2, 2, 'Reparación', '2025-06-18', '08:00:00', 'ph 4 islas', 'reparacion cambio de tarjeta', '', '', 'pendiente', '', 1, '2025-06-14 18:24:58'),
(3, 1, 'Mantenimiento', '2025-09-18', '08:00:00', 'ph katherine', 'mantenimiento split', 'escalera ultra larga', '', 'pendiente', '', 1, '2025-06-18 17:51:22'),
(5, 3, 'Instalación', '2025-06-29', '08:00:00', 'ph regalia', '', '', '', 'pendiente', '', 1, '2025-06-21 16:00:52'),
(6, 4, 'Mantenimiento', '2025-08-05', '08:00:00', 'ph 4 islas', 'mttos 4 aires', 'escalera grande', '', 'pendiente', '', 1, '2025-08-04 16:58:41');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `capacidades_aires`
--

CREATE TABLE `capacidades_aires` (
  `id` int(11) NOT NULL,
  `capacidad` varchar(50) NOT NULL,
  `btu` varchar(20) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `capacidades_aires`
--

INSERT INTO `capacidades_aires` (`id`, `capacidad`, `btu`, `activo`, `fecha_creacion`) VALUES
(1, '1 Tonelada', '12,000 BTU', 1, '2025-06-19 23:04:18'),
(2, '1.5 Toneladas', '18,000 BTU', 1, '2025-06-19 23:04:18'),
(3, '2 Toneladas', '24,000 BTU', 1, '2025-06-19 23:04:18'),
(4, '2.5 Toneladas', '30,000 BTU', 1, '2025-06-19 23:04:18'),
(5, '3 Toneladas', '36,000 BTU', 1, '2025-06-19 23:04:18'),
(6, '4 Toneladas', '48,000 BTU', 1, '2025-06-19 23:04:18'),
(7, '5 Toneladas', '60,000 BTU', 1, '2025-06-19 23:04:18'),
(8, '7.5 Toneladas', '90,000 BTU', 1, '2025-06-19 23:04:18'),
(9, '10 Toneladas', '120,000 BTU', 1, '2025-06-19 23:04:18');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `ciudad` varchar(50) DEFAULT NULL,
  `cedula_ruc` varchar(20) DEFAULT NULL,
  `tipo_cliente` enum('persona','empresa') DEFAULT 'persona',
  `activo` tinyint(1) DEFAULT 1,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_registro` datetime DEFAULT current_timestamp(),
  `notas` text DEFAULT NULL,
  `latitud` decimal(10,8) DEFAULT NULL,
  `longitud` decimal(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `nombre`, `telefono`, `email`, `direccion`, `ciudad`, `cedula_ruc`, `tipo_cliente`, `activo`, `usuario_id`, `fecha_registro`, `notas`, `latitud`, `longitud`) VALUES
(1, 'Juan Pérez', '123-4567', 'juan@email.com', 'Calle Principal 123', 'Panamá', '', 'persona', 1, NULL, '2025-06-13 11:59:01', 'hola', NULL, NULL),
(2, 'María García', '987-6588', 'maria@email.com', 'Avenida Central 456', '', '', 'persona', 1, NULL, '2025-06-13 11:59:01', '', NULL, NULL),
(3, 'pedro', '4234223', 'afaf@gmail.com', '', '', '', 'persona', 1, NULL, '2025-06-19 23:29:31', '', NULL, NULL),
(4, 'Andres Ceballos', '61990685', 'andres@gmail.com', 'ph metro view, hato pintado', 'Panama', '', 'persona', 1, NULL, '2025-07-07 22:13:23', '', 9.01222570, -79.51560216);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_modulos`
--

CREATE TABLE `configuracion_modulos` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `modulo` varchar(50) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_actualizacion` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion_modulos`
--

INSERT INTO `configuracion_modulos` (`id`, `usuario_id`, `modulo`, `activo`, `fecha_actualizacion`) VALUES
(1, 1, 'cobros', 1, '2025-08-05 14:45:17'),
(2, 1, 'calendario', 1, '2025-08-05 14:45:17'),
(3, 1, 'clientes', 1, '2025-08-05 14:45:17'),
(4, 1, 'facturar', 1, '2025-09-02 13:48:38'),
(5, 1, 'repuestos', 0, '2025-08-05 14:45:17'),
(6, 1, 'cotizar', 1, '2025-08-05 14:45:17'),
(7, 1, 'usuarios', 1, '2025-08-05 14:45:17');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id` int(11) NOT NULL,
  `numero_cotizacion` varchar(20) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `fecha_cotizacion` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `validez_dias` int(11) DEFAULT 30,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `descuento` decimal(10,2) DEFAULT 0.00,
  `impuesto` decimal(10,2) DEFAULT 0.00,
  `itbms` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  `estado` enum('pendiente','aprobada','rechazada','vencida','facturada') DEFAULT 'pendiente',
  `observaciones` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `cotizaciones`
--

INSERT INTO `cotizaciones` (`id`, `numero_cotizacion`, `cliente_id`, `fecha_cotizacion`, `fecha_vencimiento`, `validez_dias`, `subtotal`, `descuento`, `impuesto`, `itbms`, `total`, `estado`, `observaciones`, `notas`, `usuario_id`, `fecha_creacion`) VALUES
(2, 'COT-002026', 4, '2025-08-05', '2025-09-04', 30, 915.00, 0.00, 0.00, 64.05, 979.05, '', NULL, '', 1, '2025-08-05 10:31:12'),
(3, 'COT-002027', 2, '2025-08-07', '2025-09-06', 30, 90.00, 0.00, 0.00, 6.30, 96.30, '', NULL, '', 1, '2025-08-07 14:20:57'),
(4, 'COT-002028', 1, '2025-08-07', '2025-09-06', 30, 22.00, 0.00, 0.00, 1.54, 23.54, '', NULL, '', 1, '2025-08-07 18:12:52'),
(5, 'COT-002029', 3, '2025-08-07', '2025-09-06', 30, 18.50, 0.00, 0.00, 1.30, 19.80, '', NULL, '', 1, '2025-08-07 18:52:01'),
(6, 'COT-002030', 4, '2025-08-07', '2025-09-06', 30, 3.50, 0.00, 0.00, 0.25, 3.75, '', NULL, '', 1, '2025-08-07 18:53:08'),
(7, 'COT-002031', 2, '2025-08-08', '2025-09-07', 30, 38.50, 0.00, 0.00, 2.70, 41.20, 'facturada', NULL, '', 1, '2025-08-08 12:44:37'),
(8, 'COT-002032', 2, '2025-08-08', '2025-09-07', 30, 253.50, 0.00, 0.00, 17.75, 271.25, 'facturada', NULL, '', 1, '2025-08-08 12:54:41'),
(9, 'COT-002033', 4, '2025-08-21', '2025-09-20', 30, 153.50, 0.00, 0.00, 10.75, 164.25, 'pendiente', NULL, '', 1, '2025-08-21 11:21:50');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_aires_informe`
--

CREATE TABLE `detalle_aires_informe` (
  `id` int(11) NOT NULL,
  `informe_id` int(11) NOT NULL,
  `marca_aire_id` int(11) DEFAULT NULL,
  `capacidad_aire_id` int(11) DEFAULT NULL,
  `modelo_aire_id` int(11) DEFAULT NULL,
  `ubicacion` varchar(200) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_aires_informe`
--

INSERT INTO `detalle_aires_informe` (`id`, `informe_id`, `marca_aire_id`, `capacidad_aire_id`, `modelo_aire_id`, `ubicacion`, `observaciones`, `fecha_creacion`) VALUES
(1, 5, 5, 1, 10, 'dormitorio', NULL, '2025-06-20 00:10:37'),
(2, 6, 5, 1, 10, 'dormitorio 1', NULL, '2025-06-20 00:11:53'),
(3, 6, 4, 1, 10, 'sala', NULL, '2025-06-20 00:11:53'),
(4, 10, 13, 3, 2, 'dormitorio 2', '', '2025-06-21 15:47:41'),
(5, 10, 8, 3, 2, 'sala', '', '2025-06-21 15:47:41'),
(6, 11, 4, 1, 2, 'comedor', '', '2025-06-21 15:54:31'),
(7, 11, 13, 1, 10, 'radiologia', '', '2025-06-21 15:54:31'),
(8, 12, 4, 2, 2, '', '', '2025-06-21 16:15:57'),
(9, 12, 5, 2, 10, '', '', '2025-06-21 16:15:57'),
(10, 13, 5, 1, 10, 'pintura', '', '2025-06-21 16:22:51'),
(11, 13, 5, 1, 10, 'autolavado', '', '2025-06-21 16:22:51'),
(12, 13, 5, 1, 10, 'recepcion', '', '2025-06-21 16:22:51'),
(14, 18, 4, 1, 10, 'dormitorio', '', '2025-06-26 20:18:39'),
(15, 19, 5, 1, 10, '', '', '2025-06-26 21:41:43');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_cotizaciones`
--

CREATE TABLE `detalle_cotizaciones` (
  `id` int(11) NOT NULL,
  `cotizacion_id` int(11) DEFAULT NULL,
  `item` varchar(200) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `repuesto_id` int(11) DEFAULT NULL,
  `producto_servicio_id` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_cotizaciones`
--

INSERT INTO `detalle_cotizaciones` (`id`, `cotizacion_id`, `item`, `descripcion`, `repuesto_id`, `producto_servicio_id`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(2, 2, 'Instalación de Mini Split', 'Instalación completa de aire acondicionado mini split incluyendo tubería hasta 3 metros', NULL, 1, 3, 150.00, NULL),
(3, 2, 'Filtro de Aire Universal', 'Filtro lavable para mini split', NULL, 12, 1, 15.00, NULL),
(4, 2, 'Mini Split Inverter 12000 BTU', 'Aire acondicionado mini split inverter eficiencia SEER 19', NULL, 96, 1, 450.00, NULL),
(5, 3, 'Capacitor de Arranque 25mf', 'Capacitor para compresor', NULL, 17, 1, 35.00, NULL),
(6, 3, 'Contactor 25A', 'Contactor magnético para unidad', NULL, 20, 1, 55.00, NULL),
(7, 4, 'Aislante para Tubería 3/8\"', 'Metro de aislante térmico', NULL, 36, 1, 4.00, NULL),
(8, 4, 'Breaker 30A', 'Breaker termomagnético', NULL, 41, 1, 18.00, NULL),
(9, 5, 'Filtro de Aire Universal', 'Filtro lavable para mini split', NULL, 12, 1, 15.00, NULL),
(10, 5, 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', NULL, 85, 1, 3.50, NULL),
(11, 6, 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', NULL, 35, 1, 3.50, NULL),
(12, 7, 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', NULL, 35, 1, 3.50, NULL),
(13, 7, 'Aspas de Condensador', 'Aspas metálicas para unidad exterior', NULL, 75, 1, 35.00, NULL),
(14, 8, 'Cambio de Compresor', 'Reemplazo de compresor dañado', NULL, 9, 1, 250.00, NULL),
(15, 8, 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', NULL, 35, 1, 3.50, NULL),
(16, 9, 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', NULL, 35, 1, 3.50, NULL),
(17, 9, 'Instalación de Mini Split', 'Instalación completa de aire acondicionado mini split incluyendo tubería hasta 3 metros', NULL, 1, 1, 150.00, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_facturas`
--

CREATE TABLE `detalle_facturas` (
  `id` int(11) NOT NULL,
  `factura_id` int(11) DEFAULT NULL,
  `repuesto_id` int(11) DEFAULT NULL,
  `informe_id` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precio_unitario` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_facturas`
--

INSERT INTO `detalle_facturas` (`id`, `factura_id`, `repuesto_id`, `informe_id`, `descripcion`, `cantidad`, `precio_unitario`, `subtotal`) VALUES
(2, 4, NULL, 24, 'reparacion de tarjeta - 06/08/2025', 1, 150.00, 150.00),
(3, 5, NULL, 6, 'instalacion - ph ancon - 20/06/2025', 1, 350.00, 350.00),
(4, 39, NULL, NULL, 'PROD-0035 - Aislante para Tubería 1/4\"', 1, 3.50, NULL),
(5, 39, NULL, NULL, 'PROD-0075 - Aspas de Condensador', 1, 35.00, NULL),
(6, 40, NULL, NULL, 'PROD-0009 - Cambio de Compresor', 1, 250.00, NULL),
(7, 40, NULL, NULL, 'PROD-0035 - Aislante para Tubería 1/4\"', 1, 3.50, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `facturas`
--

CREATE TABLE `facturas` (
  `id` int(11) NOT NULL,
  `numero_factura` varchar(20) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `fecha_factura` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `descuento` decimal(10,2) DEFAULT 0.00,
  `impuesto` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) DEFAULT 0.00,
  `estado` enum('pendiente','pagada','anulada') DEFAULT 'pendiente',
  `metodo_pago` enum('efectivo','tarjeta','transferencia','cheque') DEFAULT 'efectivo',
  `observaciones` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `facturas`
--

INSERT INTO `facturas` (`id`, `numero_factura`, `cliente_id`, `fecha_factura`, `fecha_vencimiento`, `subtotal`, `descuento`, `impuesto`, `total`, `estado`, `metodo_pago`, `observaciones`, `usuario_id`, `fecha_creacion`) VALUES
(1, 'FAC-000001', 1, '2025-08-07', '2025-09-06', 500.00, 0.00, 35.00, 535.00, 'pendiente', 'efectivo', 'Factura de ejemplo - Servicios de mantenimiento', 1, '2025-08-07 13:35:04'),
(2, 'FAC-000002', 2, '2025-07-23', '2025-08-22', 350.00, 50.00, 21.00, 321.00, 'pendiente', 'efectivo', 'Factura de ejemplo - Instalación de equipos', 1, '2025-08-07 13:35:04'),
(4, NULL, 3, '2025-08-07', '2025-09-06', 150.00, 0.00, 10.50, 160.50, 'pendiente', 'efectivo', '', 1, '2025-08-07 13:58:29'),
(5, 'FAC-000003', 1, '2025-08-07', '2025-09-06', 350.00, 0.00, 24.50, 374.50, 'pendiente', 'efectivo', '', 1, '2025-08-07 14:06:37'),
(30, 'TEST-001', 4, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 'pendiente', 'efectivo', NULL, 1, '2025-08-07 18:37:42'),
(31, 'TEST-002', 4, NULL, NULL, 0.00, 0.00, 0.00, 0.00, 'pendiente', 'efectivo', NULL, 1, '2025-08-07 18:37:42'),
(32, 'FAC-000032', 4, '2025-08-07', NULL, 915.00, 0.00, 0.00, 979.05, 'pendiente', 'efectivo', NULL, 1, '2025-08-07 18:42:47'),
(33, 'FAC-000033', 1, '2025-08-07', NULL, 22.00, 0.00, 0.00, 23.54, 'pendiente', 'efectivo', NULL, 1, '2025-08-07 18:47:15'),
(34, 'FAC-000034', 2, '2025-08-07', NULL, 90.00, 0.00, 0.00, 96.30, 'pendiente', 'efectivo', NULL, 1, '2025-08-07 18:48:16'),
(35, 'FAC-000035', 1, '2025-08-07', NULL, 22.00, 0.00, 0.00, 23.54, 'pagada', 'efectivo', NULL, 1, '2025-08-07 18:51:07'),
(36, 'FAC-000036', 3, '2025-08-07', NULL, 18.50, 0.00, 0.00, 19.80, 'pagada', 'efectivo', NULL, 1, '2025-08-07 18:52:27'),
(37, 'FAC-000037', 1, '2025-08-07', NULL, 22.00, 0.00, 0.00, 23.54, 'pagada', 'efectivo', NULL, 1, '2025-08-07 18:52:55'),
(38, 'FAC-000038', 4, '2025-08-07', NULL, 3.50, 0.00, 0.00, 3.75, 'pagada', 'efectivo', NULL, 1, '2025-08-07 18:53:25'),
(39, 'FAC-000039', 2, '2025-08-08', '2025-09-07', 38.50, 0.00, 0.00, 41.20, 'pagada', 'efectivo', '', 1, '2025-08-08 12:44:53'),
(40, 'FAC-000040', 2, '2025-08-08', '2025-09-07', 253.50, 0.00, 0.00, 271.25, 'pendiente', 'efectivo', '', 1, '2025-08-08 12:55:03');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `imagenes_informe`
--

CREATE TABLE `imagenes_informe` (
  `id` int(11) NOT NULL,
  `informe_id` int(11) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `nombre_original` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `orden_imagen` int(11) DEFAULT 1,
  `fecha_subida` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `imagenes_informe`
--

INSERT INTO `imagenes_informe` (`id`, `informe_id`, `nombre_archivo`, `nombre_original`, `descripcion`, `orden_imagen`, `fecha_subida`) VALUES
(1, 15, 'img_15_1_1750910260.jpg', 'IMG_7571.jpg', '', 1, '2025-06-25 22:57:40'),
(4, 19, 'img_19_1_1750992103.jpg', '1.JPG', '', 1, '2025-06-26 21:41:43'),
(5, 19, 'img_19_2_1750992103.jpeg', '3.JPEG', '', 2, '2025-06-26 21:41:43'),
(6, 21, 'img_21_0_1751943608.jpg', '2.jpg', '', 1, '2025-07-07 22:00:08'),
(7, 22, 'img_22_0_1751990414.jpg', 'image.jpg', '', 1, '2025-07-08 11:00:14'),
(8, 26, 'img_26_0_1754676229.jpg', 'image.jpg', '', 1, '2025-08-08 13:03:49'),
(9, 26, 'img_26_1_1754676229.jpeg', 'IMG_0920.jpeg', '', 2, '2025-08-08 13:03:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `informes`
--

CREATE TABLE `informes` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `titulo` varchar(200) NOT NULL,
  `tipo_informe` enum('instalacion','mantenimiento','reparacion','limpieza','inspeccion','diagnostico','otros') DEFAULT 'mantenimiento',
  `fecha_informe` date DEFAULT NULL,
  `duracion_trabajo` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `recursos_necesarios` text DEFAULT NULL,
  `marca_aire_id` int(11) DEFAULT NULL,
  `capacidad_aire_id` int(11) DEFAULT NULL,
  `modelo_aire_id` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `garantia` text DEFAULT NULL,
  `estado` enum('borrador','finalizado','enviado') DEFAULT 'borrador',
  `estado_pago` enum('pendiente','pagado','facturado') DEFAULT 'pendiente',
  `tipo_pago` enum('efectivo','yappy','ach','cheque') DEFAULT NULL,
  `monto_pendiente` decimal(10,2) DEFAULT NULL,
  `fecha_pago` date DEFAULT NULL,
  `notas_pago` text DEFAULT NULL,
  `archivo_pdf` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `informes`
--

INSERT INTO `informes` (`id`, `cliente_id`, `titulo`, `tipo_informe`, `fecha_informe`, `duracion_trabajo`, `descripcion`, `recursos_necesarios`, `marca_aire_id`, `capacidad_aire_id`, `modelo_aire_id`, `observaciones`, `garantia`, `estado`, `estado_pago`, `tipo_pago`, `monto_pendiente`, `fecha_pago`, `notas_pago`, `archivo_pdf`, `usuario_id`, `fecha_creacion`) VALUES
(1, 1, 'instalacion', 'instalacion', '2025-06-13', '5 horas', 'limpieza completa e instalacion aire 12 mil btu ', '3 metros tuberias 3 metros de cable', NULL, NULL, NULL, '', NULL, 'finalizado', 'pendiente', NULL, 150.00, NULL, NULL, 'informe_1_Juan_P__rez_2025-06-18.pdf', 1, '2025-06-13 12:20:58'),
(2, 2, 'instalacion', 'instalacion', '2025-06-13', '6 horas', 'insalacion back to back', 'tuberia 3 meetros', NULL, NULL, NULL, '', NULL, 'finalizado', 'pendiente', NULL, 200.00, NULL, NULL, 'informe_2_Mar__a_Garc__a_2025-06-18.pdf', 1, '2025-06-14 19:04:57'),
(3, 2, 'manteminiento split', 'mantenimiento', '2025-06-18', '6 horas', 'mantenimienots realizados 5 split ', '', NULL, NULL, NULL, '', NULL, 'finalizado', 'pendiente', NULL, 350.00, NULL, NULL, 'informe_3_Mar__a_Garc__a_2025-06-18.pdf', 1, '2025-06-18 16:49:24'),
(4, 1, 'diagnostico - ph 4 islas', 'diagnostico', '2025-06-18', '80am - 10am', 'diagnostico de lavadora', '', NULL, NULL, NULL, '', NULL, 'finalizado', 'pendiente', NULL, 500.00, NULL, NULL, 'informe_4_Juan_P__rez_2025-06-18.pdf', 1, '2025-06-18 17:58:11'),
(5, 3, 'instalacion - ph regalia', 'instalacion', '2025-06-19', '8 am - 2 pm', 'instalcion 1 aire ph regalia', '', 5, 1, 10, '', NULL, 'finalizado', 'pendiente', NULL, 150.00, NULL, NULL, 'pdfs/informes/informe_5_2025-06-20.pdf', 1, '2025-06-20 00:10:37'),
(6, 1, 'instalacion - ph ancon', 'instalacion', '2025-06-20', '2pm - 6pm', 'instalacion 2 aire ph ancon', '', 5, 1, 10, '', NULL, 'finalizado', 'facturado', NULL, 350.00, NULL, NULL, 'pdfs/informes/informe_6_2025-06-20.pdf', 1, '2025-06-20 00:11:53'),
(7, 2, 'reparacion - ph san roque', 'reparacion', '2025-06-21', '8 am - 11 am', 'reparacion capacitor', '', 2, 1, 10, '', NULL, 'finalizado', 'pagado', 'ach', 35.00, NULL, '', NULL, NULL, '2025-06-21 15:29:13'),
(8, 1, 'diagnostico aire', 'diagnostico', '2025-06-21', '10 am - 1 pm', 'diagnostico del aire', '', 10, 1, 10, '', NULL, 'finalizado', 'pagado', 'efectivo', NULL, '2025-06-21', '', NULL, NULL, '2025-06-21 15:34:56'),
(9, 1, 'inpesccion', 'inspeccion', '2025-06-21', '8 am - 10 am', 'dsad', NULL, NULL, NULL, NULL, NULL, NULL, 'finalizado', 'pagado', 'yappy', NULL, '2025-06-21', NULL, NULL, 1, '2025-06-21 15:45:58'),
(10, 2, 'instalacion - ph san mares', 'instalacion', '2025-06-21', '8 am - 6 pm', 'instalacion de 3 aires en ph san mares', 'tuberia , tey de tela, escaleras de 7 metros', 5, 2, 10, NULL, NULL, 'finalizado', 'pendiente', NULL, 200.00, NULL, NULL, NULL, 1, '2025-06-21 15:47:41'),
(11, 1, 'instalacion - clinica san luis', 'instalacion', '2025-06-21', '2pm - 6pm', 'instalacion de 3 equipo clinica de san luis', 'tuberias escaleras de 7 metros , tey de tela', 5, 1, 10, NULL, NULL, 'finalizado', 'pagado', 'yappy', NULL, '2025-06-21', NULL, NULL, 1, '2025-06-21 15:54:31'),
(12, 1, 'diagnostico - ph 5 islas', 'instalacion', '2025-06-21', '8 am - 2 pm', 'instalacion aires split en ph 5islas', 'escalera drill bomba', 5, 1, 10, NULL, NULL, 'finalizado', 'pendiente', NULL, 500.00, NULL, NULL, NULL, 1, '2025-06-21 16:15:57'),
(13, 3, 'mantenimiento - fans cars', 'mantenimiento', '2025-06-21', '8 am - 5 pm', 'mantenimientos en empresa 4 aires', 'tobo hidrolavadoras', 5, 1, 10, NULL, NULL, 'finalizado', 'pendiente', NULL, 100.00, NULL, NULL, NULL, 1, '2025-06-21 16:22:51'),
(14, 1, 'instalacion - ph regalia', 'instalacion', '2025-06-25', NULL, 'instalacion', NULL, 5, 1, 10, NULL, NULL, 'finalizado', 'pagado', 'ach', NULL, '2025-06-26', NULL, NULL, 1, '2025-06-25 22:48:07'),
(15, 3, 'reparacion', 'reparacion', '2025-06-25', '5 horas', 'reparacion de tarjeta', NULL, 10, 2, 10, NULL, NULL, 'finalizado', 'pagado', 'efectivo', NULL, '2025-06-26', NULL, NULL, 1, '2025-06-25 22:57:40'),
(17, 2, 'reparacion de aire', 'reparacion', '2025-06-25', '8 am - 2 pm', 'reparacion de tarjeta', NULL, 5, 1, 10, NULL, NULL, 'finalizado', 'pagado', 'yappy', 50.00, NULL, '', NULL, 1, '2025-06-25 23:20:52'),
(18, 1, 'reparacion - ph san roque', 'reparacion', '2025-06-26', NULL, 'reparacion', NULL, 5, 1, 10, NULL, NULL, 'finalizado', 'pendiente', NULL, 30.00, NULL, NULL, NULL, 1, '2025-06-26 20:18:39'),
(19, 1, 'instalacion - ph ancon', 'instalacion', '2025-06-26', '8 am - 2 pm', 'instalacion', NULL, 5, 1, 10, NULL, NULL, 'finalizado', 'pagado', 'efectivo', 120.00, NULL, '', NULL, 1, '2025-06-26 21:41:43'),
(20, 2, 'instalacion - ph regalia', 'instalacion', '2025-06-29', '8 am - 2 pm', 'instalacion', NULL, 5, 1, 10, NULL, NULL, 'finalizado', 'pagado', 'efectivo', 100.00, '2025-08-10', '', NULL, 1, '2025-06-29 12:07:46'),
(21, 1, 'reparacion tarjeta', 'reparacion', '2025-07-07', '8 am - 2 pm', 'reaparacion', '', 5, 1, 10, '', '2 meses', 'finalizado', 'pagado', 'cheque', 100.00, '2025-07-08', '', NULL, 1, '2025-07-07 22:00:08'),
(22, 4, 'Mantenimiento preventivo', 'mantenimiento', '2025-07-08', '8:15 a 10:00am', 'Mantenimiento y destape de desgue', '', 17, 3, 10, '', '', 'finalizado', 'pagado', 'yappy', NULL, '2025-07-08', '', NULL, 1, '2025-07-08 11:00:14'),
(23, 4, 'instalacion de aire piso techo', 'instalacion', '2025-07-23', '8 am - 2 pm', 'instalacion ph aquamarina', 'escalera drill, guantes', 5, 1, 3, '', '', 'finalizado', 'pagado', 'yappy', 150.00, '2025-07-23', '', NULL, 1, '2025-07-23 21:54:25'),
(24, 3, 'reparacion de tarjeta', 'reparacion', '2025-08-06', '8 am - 2 pm', 'cambio de tarjeta', '', 5, 1, 1, '', '', 'finalizado', 'facturado', NULL, 150.00, NULL, '', NULL, 1, '2025-08-06 13:12:47'),
(25, 1, 'MANTENIMIENTO - ph regalia', 'mantenimiento', '2025-08-08', '2pm - 6pm', 'mttos 4 aires lg', '', 1, 1, 2, '', '', 'finalizado', 'pendiente', NULL, 45.00, NULL, '', NULL, 1, '2025-08-08 12:53:14'),
(26, 3, 'Diagnostico', 'diagnostico', '2025-08-08', '7:00 AM a 9:00 AM', 'Dañado la tarjeta', '', 17, 2, 2, '', '', 'finalizado', 'pendiente', NULL, 55.00, NULL, '', NULL, 1, '2025-08-08 13:03:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marcas_aires`
--

CREATE TABLE `marcas_aires` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `marcas_aires`
--

INSERT INTO `marcas_aires` (`id`, `nombre`, `activo`, `fecha_creacion`) VALUES
(1, 'LG', 1, '2025-06-19 23:04:18'),
(2, 'Samsung', 1, '2025-06-19 23:04:18'),
(3, 'Mitsubishi', 1, '2025-06-19 23:04:18'),
(4, 'Daikin', 1, '2025-06-19 23:04:18'),
(5, 'Carrier', 1, '2025-06-19 23:04:18'),
(6, 'York', 1, '2025-06-19 23:04:18'),
(7, 'Trane', 1, '2025-06-19 23:04:18'),
(8, 'Goodman', 1, '2025-06-19 23:04:18'),
(9, 'Rheem', 1, '2025-06-19 23:04:18'),
(10, 'Fujitsu', 1, '2025-06-19 23:04:18'),
(11, 'Panasonic', 1, '2025-06-19 23:04:18'),
(12, 'Sharp', 1, '2025-06-19 23:04:18'),
(13, 'Electrolux', 1, '2025-06-19 23:04:18'),
(14, 'Midea', 1, '2025-06-19 23:04:18'),
(15, 'Gree', 1, '2025-06-19 23:04:18'),
(16, 'flow', 1, '2025-06-19 23:23:02'),
(17, 'hisense', 1, '2025-06-19 23:23:13'),
(18, 'sankey', 1, '2025-06-19 23:30:18');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modelos_aires`
--

CREATE TABLE `modelos_aires` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('mini_split','split_piso_techo','central','ventana','portatil','cassette','otros') DEFAULT 'mini_split',
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `modelos_aires`
--

INSERT INTO `modelos_aires` (`id`, `nombre`, `tipo`, `activo`, `fecha_creacion`) VALUES
(1, 'Mini Split Residencial', 'mini_split', 1, '2025-06-19 23:04:18'),
(2, 'Mini Split Comercial', 'mini_split', 1, '2025-06-19 23:04:18'),
(3, 'Split Piso Techo', 'split_piso_techo', 1, '2025-06-19 23:04:18'),
(4, 'Unidad Central', 'central', 1, '2025-06-19 23:04:18'),
(5, 'Aire de Ventana', 'ventana', 1, '2025-06-19 23:04:18'),
(6, 'Aire Portátil', 'portatil', 1, '2025-06-19 23:04:18'),
(7, 'Cassette 4 Vías', 'cassette', 1, '2025-06-19 23:04:18'),
(8, 'Cassette 2 Vías', 'cassette', 1, '2025-06-19 23:04:18'),
(9, 'Split Ducto', 'otros', 1, '2025-06-19 23:04:18'),
(10, 'mini split', 'mini_split', 1, '2025-06-19 23:22:33');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos_servicios`
--

CREATE TABLE `productos_servicios` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `nombre` varchar(200) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL,
  `tipo` enum('producto','servicio','herramienta') DEFAULT 'producto',
  `categoria` varchar(100) DEFAULT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `btu` int(11) DEFAULT 0,
  `toneladas` decimal(3,2) DEFAULT 0.00,
  `capacidad_btu` int(11) DEFAULT NULL,
  `capacidad_tons` decimal(5,2) DEFAULT NULL,
  `es_inverter` tinyint(1) DEFAULT 0,
  `stock_actual` int(11) DEFAULT 0,
  `medidas` varchar(100) DEFAULT NULL,
  `peso` varchar(50) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `stock_minimo` int(11) DEFAULT 0,
  `ubicacion` varchar(100) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos_servicios`
--

INSERT INTO `productos_servicios` (`id`, `codigo`, `nombre`, `descripcion`, `precio`, `tipo`, `categoria`, `marca`, `modelo`, `btu`, `toneladas`, `capacidad_btu`, `capacidad_tons`, `es_inverter`, `stock_actual`, `medidas`, `peso`, `stock`, `stock_minimo`, `ubicacion`, `activo`, `fecha_creacion`) VALUES
(1, 'PROD-0001', 'Instalación de Mini Split', 'Instalación completa de aire acondicionado mini split incluyendo tubería hasta 3 metros', 150.00, 'servicio', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(2, 'PROD-0002', 'Instalación de Split Central', 'Instalación de unidad central con ductos', 350.00, 'servicio', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(3, 'PROD-0003', 'Instalación de Ventana', 'Instalación de aire de ventana con soporte', 75.00, 'servicio', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(4, 'PROD-0004', 'Mantenimiento Preventivo Mini Split', 'Limpieza completa, revisión de presiones y carga de gas', 75.00, 'servicio', 'Mantenimiento', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(5, 'PROD-0005', 'Mantenimiento Preventivo Central', 'Mantenimiento completo de sistema central', 125.00, 'servicio', 'Mantenimiento', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(6, 'PROD-0006', 'Limpieza Profunda', 'Limpieza química profunda de serpentines', 95.00, 'servicio', 'Mantenimiento', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(7, 'PROD-0007', 'Diagnóstico de Fallas', 'Revisión completa para detectar problemas', 50.00, 'servicio', 'Diagnóstico', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(8, 'PROD-0008', 'Reparación de Fuga', 'Detección y reparación de fuga de refrigerante', 150.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(9, 'PROD-0009', 'Cambio de Compresor', 'Reemplazo de compresor dañado', 250.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(10, 'PROD-0010', 'Carga de Gas R410A', 'Recarga de gas refrigerante por libra', 35.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(11, 'PROD-0011', 'Carga de Gas R22', 'Recarga de gas refrigerante por libra', 45.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(12, 'PROD-0012', 'Filtro de Aire Universal', 'Filtro lavable para mini split', 15.00, 'producto', 'Filtros', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(13, 'PROD-0013', 'Filtro HEPA', 'Filtro de alta eficiencia', 35.00, 'producto', 'Filtros', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(14, 'PROD-0014', 'Control Remoto Universal', 'Control compatible con múltiples marcas', 25.00, 'producto', 'Controles', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(15, 'PROD-0015', 'Control WiFi Smart', 'Control inteligente por aplicación móvil', 85.00, 'producto', 'Controles', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(16, 'PROD-0016', 'Termostato Digital', 'Termostato programable 7 días', 95.00, 'producto', 'Controles', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(17, 'PROD-0017', 'Capacitor de Arranque 25mf', 'Capacitor para compresor', 35.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(18, 'PROD-0018', 'Capacitor de Arranque 35mf', 'Capacitor para compresor', 40.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(19, 'PROD-0019', 'Capacitor de Arranque 45mf', 'Capacitor para compresor', 45.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(20, 'PROD-0020', 'Contactor 25A', 'Contactor magnético para unidad', 55.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(21, 'PROD-0021', 'Relay de Arranque', 'Relay para compresor', 45.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(22, 'PROD-0022', 'Motor Ventilador Interior', 'Motor para evaporador', 125.00, 'producto', 'Motores', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(23, 'PROD-0023', 'Motor Ventilador Exterior', 'Motor para condensador', 145.00, 'producto', 'Motores', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(24, 'PROD-0024', 'Turbina de Evaporador', 'Turbina plástica para mini split', 45.00, 'producto', 'Ventilación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(25, 'PROD-0025', 'Aspas de Condensador', 'Aspas metálicas para unidad exterior', 35.00, 'producto', 'Ventilación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(26, 'PROD-0026', 'Sensor de Temperatura', 'Termistor para evaporador', 25.00, 'producto', 'Sensores', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(27, 'PROD-0027', 'Tarjeta Electrónica Universal', 'Tarjeta de control para mini split', 185.00, 'producto', 'Electrónica', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(28, 'PROD-0028', 'Kit de Instalación 1/4-3/8', 'Kit completo con tubería de cobre 3m', 125.00, 'producto', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(29, 'PROD-0029', 'Kit de Instalación 1/4-1/2', 'Kit completo con tubería de cobre 3m', 145.00, 'producto', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(30, 'PROD-0030', 'Kit de Instalación 3/8-5/8', 'Kit completo con tubería de cobre 3m', 165.00, 'producto', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(31, 'PROD-0031', 'Tubería de Cobre 1/4\"', 'Metro de tubería de cobre', 8.50, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(32, 'PROD-0032', 'Tubería de Cobre 3/8\"', 'Metro de tubería de cobre', 12.00, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(33, 'PROD-0033', 'Tubería de Cobre 1/2\"', 'Metro de tubería de cobre', 15.00, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(34, 'PROD-0034', 'Tubería de Cobre 5/8\"', 'Metro de tubería de cobre', 18.00, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(35, 'PROD-0035', 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', 3.50, 'producto', 'Aislantes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(36, 'PROD-0036', 'Aislante para Tubería 3/8\"', 'Metro de aislante térmico', 4.00, 'producto', 'Aislantes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(37, 'PROD-0037', 'Cinta de Aislar Blanca', 'Rollo de cinta aislante', 5.00, 'producto', 'Aislantes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(38, 'PROD-0038', 'Cable 14 AWG', 'Metro de cable eléctrico', 2.50, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(39, 'PROD-0039', 'Cable 12 AWG', 'Metro de cable eléctrico', 3.50, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(40, 'PROD-0040', 'Breaker 20A', 'Breaker termomagnético', 15.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(41, 'PROD-0041', 'Breaker 30A', 'Breaker termomagnético', 18.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(42, 'PROD-0042', 'Soporte de Pared', 'Soporte metálico para unidad exterior', 45.00, 'producto', 'Soportes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(43, 'PROD-0043', 'Base de Concreto', 'Base para unidad exterior', 35.00, 'producto', 'Soportes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(44, 'PROD-0044', 'Manguera de Drenaje', 'Metro de manguera para condensado', 2.00, 'producto', 'Drenaje', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(45, 'PROD-0045', 'Bomba de Condensado', 'Bomba automática para drenaje', 85.00, 'producto', 'Drenaje', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(46, 'PROD-0046', 'Manifold Digital', 'Juego de manómetros digitales', 450.00, 'herramienta', 'Medición', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(47, 'PROD-0047', 'Detector de Fugas', 'Detector electrónico de refrigerante', 350.00, 'herramienta', 'Diagnóstico', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(48, 'PROD-0048', 'Bomba de Vacío 6CFM', 'Bomba de vacío profesional', 285.00, 'herramienta', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(49, 'PROD-0049', 'Juego de Llaves Allen', 'Set completo para HVAC', 45.00, 'herramienta', 'Herramientas', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(50, 'PROD-0050', 'Termómetro Infrarrojo', 'Medidor de temperatura sin contacto', 65.00, 'herramienta', 'Medición', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:18:55'),
(51, 'PROD-0051', 'Instalación de Mini Split', 'Instalación completa de aire acondicionado mini split incluyendo tubería hasta 3 metros', 150.00, 'servicio', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(52, 'PROD-0052', 'Instalación de Split Central', 'Instalación de unidad central con ductos', 350.00, 'servicio', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(53, 'PROD-0053', 'Instalación de Ventana', 'Instalación de aire de ventana con soporte', 75.00, 'servicio', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(54, 'PROD-0054', 'Mantenimiento Preventivo Mini Split', 'Limpieza completa, revisión de presiones y carga de gas', 75.00, 'servicio', 'Mantenimiento', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(55, 'PROD-0055', 'Mantenimiento Preventivo Central', 'Mantenimiento completo de sistema central', 125.00, 'servicio', 'Mantenimiento', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(56, 'PROD-0056', 'Limpieza Profunda', 'Limpieza química profunda de serpentines', 95.00, 'servicio', 'Mantenimiento', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(57, 'PROD-0057', 'Diagnóstico de Fallas', 'Revisión completa para detectar problemas', 50.00, 'servicio', 'Diagnóstico', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(58, 'PROD-0058', 'Reparación de Fuga', 'Detección y reparación de fuga de refrigerante', 150.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(59, 'PROD-0059', 'Cambio de Compresor', 'Reemplazo de compresor dañado', 250.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(60, 'PROD-0060', 'Carga de Gas R410A', 'Recarga de gas refrigerante por libra', 35.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(61, 'PROD-0061', 'Carga de Gas R22', 'Recarga de gas refrigerante por libra', 45.00, 'servicio', 'Reparación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(62, 'PROD-0062', 'Filtro de Aire Universal', 'Filtro lavable para mini split', 15.00, 'producto', 'Filtros', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(63, 'PROD-0063', 'Filtro HEPA', 'Filtro de alta eficiencia', 35.00, 'producto', 'Filtros', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(64, 'PROD-0064', 'Control Remoto Universal', 'Control compatible con múltiples marcas', 25.00, 'producto', 'Controles', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(65, 'PROD-0065', 'Control WiFi Smart', 'Control inteligente por aplicación móvil', 85.00, 'producto', 'Controles', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(66, 'PROD-0066', 'Termostato Digital', 'Termostato programable 7 días', 95.00, 'producto', 'Controles', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(67, 'PROD-0067', 'Capacitor de Arranque 25mf', 'Capacitor para compresor', 35.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(68, 'PROD-0068', 'Capacitor de Arranque 35mf', 'Capacitor para compresor', 40.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(69, 'PROD-0069', 'Capacitor de Arranque 45mf', 'Capacitor para compresor', 45.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(70, 'PROD-0070', 'Contactor 25A', 'Contactor magnético para unidad', 55.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(71, 'PROD-0071', 'Relay de Arranque', 'Relay para compresor', 45.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(72, 'PROD-0072', 'Motor Ventilador Interior', 'Motor para evaporador', 125.00, 'producto', 'Motores', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(73, 'PROD-0073', 'Motor Ventilador Exterior', 'Motor para condensador', 145.00, 'producto', 'Motores', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(74, 'PROD-0074', 'Turbina de Evaporador', 'Turbina plástica para mini split', 45.00, 'producto', 'Ventilación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(75, 'PROD-0075', 'Aspas de Condensador', 'Aspas metálicas para unidad exterior', 35.00, 'producto', 'Ventilación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(76, 'PROD-0076', 'Sensor de Temperatura', 'Termistor para evaporador', 25.00, 'producto', 'Sensores', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(77, 'PROD-0077', 'Tarjeta Electrónica Universal', 'Tarjeta de control para mini split', 185.00, 'producto', 'Electrónica', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(78, 'PROD-0078', 'Kit de Instalación 1/4-3/8', 'Kit completo con tubería de cobre 3m', 125.00, 'producto', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(79, 'PROD-0079', 'Kit de Instalación 1/4-1/2', 'Kit completo con tubería de cobre 3m', 145.00, 'producto', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(80, 'PROD-0080', 'Kit de Instalación 3/8-5/8', 'Kit completo con tubería de cobre 3m', 165.00, 'producto', 'Instalación', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(81, 'PROD-0081', 'Tubería de Cobre 1/4\"', 'Metro de tubería de cobre', 8.50, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(82, 'PROD-0082', 'Tubería de Cobre 3/8\"', 'Metro de tubería de cobre', 12.00, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(83, 'PROD-0083', 'Tubería de Cobre 1/2\"', 'Metro de tubería de cobre', 15.00, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(84, 'PROD-0084', 'Tubería de Cobre 5/8\"', 'Metro de tubería de cobre', 18.00, 'producto', 'Tuberías', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(85, 'PROD-0085', 'Aislante para Tubería 1/4\"', 'Metro de aislante térmico', 3.50, 'producto', 'Aislantes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(86, 'PROD-0086', 'Aislante para Tubería 3/8\"', 'Metro de aislante térmico', 4.00, 'producto', 'Aislantes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(87, 'PROD-0087', 'Cinta de Aislar Blanca', 'Rollo de cinta aislante', 5.00, 'producto', 'Aislantes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(88, 'PROD-0088', 'Cable 14 AWG', 'Metro de cable eléctrico', 2.50, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(89, 'PROD-0089', 'Cable 12 AWG', 'Metro de cable eléctrico', 3.50, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(90, 'PROD-0090', 'Breaker 20A', 'Breaker termomagnético', 15.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(91, 'PROD-0091', 'Breaker 30A', 'Breaker termomagnético', 18.00, 'producto', 'Eléctricos', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(92, 'PROD-0092', 'Soporte de Pared', 'Soporte metálico para unidad exterior', 45.00, 'producto', 'Soportes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(93, 'PROD-0093', 'Base de Concreto', 'Base para unidad exterior', 35.00, 'producto', 'Soportes', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(94, 'PROD-0094', 'Manguera de Drenaje', 'Metro de manguera para condensado', 2.00, 'producto', 'Drenaje', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(95, 'PROD-0095', 'Bomba de Condensado', 'Bomba automática para drenaje', 85.00, 'producto', 'Drenaje', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-08-04 10:21:08'),
(96, 'AC-001', 'Mini Split Inverter 12000 BTU', 'Aire acondicionado mini split inverter eficiencia SEER 19', 450.00, 'producto', 'Aires Acondicionados', 'LG', 'VM122C7', 0, 0.00, 12000, 1.00, 1, 0, '790x285x210mm', NULL, 5, 0, NULL, 1, '2025-08-04 16:43:33'),
(97, 'AC-002', 'Mini Split Inverter 18000 BTU', 'Aire acondicionado mini split inverter eficiencia SEER 19', 650.00, 'producto', 'Aires Acondicionados', 'Samsung', 'AR18TSHZAWKN', 0, 0.00, 18000, 1.50, 1, 0, '880x285x210mm', NULL, 3, 0, NULL, 1, '2025-08-04 16:43:33'),
(98, 'AC-003', 'Split Piso Techo 24000 BTU', 'Aire acondicionado tipo piso techo', 850.00, 'producto', 'Aires Acondicionados', 'Carrier', 'PT-24000', 0, 0.00, 24000, 2.00, 0, 0, '1040x680x240mm', NULL, 2, 0, NULL, 1, '2025-08-04 16:43:33'),
(99, 'AC-004', 'Split Cassette 36000 BTU', 'Aire acondicionado tipo cassette 4 vías', 1250.00, 'producto', 'Aires Acondicionados', 'Daikin', 'FCQ36', 0, 0.00, 36000, 3.00, 1, 0, '840x840x290mm', NULL, 1, 0, NULL, 1, '2025-08-04 16:43:33'),
(100, 'AC-005', 'Mini Split 9000 BTU', 'Aire acondicionado mini split convencional', 280.00, 'producto', 'Aires Acondicionados', 'Midea', 'MSC-09CRN1', 0, 0.00, 9000, 0.75, 0, 0, '720x250x190mm', NULL, 8, 0, NULL, 1, '2025-08-04 16:43:33'),
(101, 'PROD-0096', 'AIRE ACONDICIONADO INVERTER PANASONIC 12.000BTU  SEER 18', '', 450.00, 'producto', 'AIRES', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:43:24'),
(102, 'PROD-0097', 'AIRE ACONDICIONADO INVERTER PANASONIC 12.000BTU  SEER 18', '', 450.00, 'producto', 'AIRES', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:47:01'),
(103, 'PROD-0098', 'AIRE ACONDICIONADO INVERTER PANASONIC 12.000BTU  SEER 18', '', 450.00, 'producto', 'AIRES', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:47:04'),
(104, 'PROD-0099', 'AIRE ACONDICIONADO INVERTER PANASONIC 12.000BTU  SEER 18', '', 450.00, 'producto', 'instalacion', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:47:18'),
(105, 'SERV-0001', 'AIRE ACONDICIONADO INVERTER PANASONIC 12.000BTU  SEER 18', '', 450.00, 'servicio', 'instalacion', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:47:23'),
(106, 'SERV-0002', 'AIRE ACONDICIONADO INVERTER PANASONIC 12.000BTU  SEER 18', 'jhjj', 450.00, 'servicio', 'instalacion', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:47:27'),
(107, 'HERR-0001', 'pala', 'hola', 25.00, 'herramienta', '', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:48:06'),
(108, 'HERR-0002', 'pala', 'hola', 25.00, 'herramienta', '', NULL, NULL, 0, 0.00, NULL, NULL, 0, 0, NULL, NULL, 0, 0, NULL, 1, '2025-09-02 13:48:14');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `repuestos`
--

CREATE TABLE `repuestos` (
  `id` int(11) NOT NULL,
  `codigo` varchar(50) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `categoria` enum('Compresores','Condensadores','Evaporadores','Filtros','Válvulas','Refrigerante','Sensores','Controles','Tuberías','Accesorios','Herramientas','Otros') DEFAULT 'Otros',
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `medida` varchar(50) DEFAULT NULL,
  `precio_venta` decimal(10,2) DEFAULT NULL,
  `stock_actual` int(11) DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `fecha_registro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `repuestos`
--

INSERT INTO `repuestos` (`id`, `codigo`, `nombre`, `descripcion`, `categoria`, `marca`, `modelo`, `medida`, `precio_venta`, `stock_actual`, `foto`, `activo`, `fecha_registro`) VALUES
(1, 'AC001', 'Compresor 1 HP', 'Compresor para aire acondicionado residencial', 'Compresores', 'Tecumseh', NULL, '1 HP', 450.00, 5, 'compresor_1hp.jpg', 1, '2025-06-13 11:59:01'),
(2, 'AC002', 'Filtro de Aire 20x25', 'Filtro de aire plisado alta eficiencia', 'Filtros', 'Honeywell', NULL, '20\"x25\"x1\"', 15.00, 50, 'filtro_20x25.jpg', 1, '2025-06-13 11:59:01'),
(3, 'AC003', 'Refrigerante R-410A', 'Gas refrigerante R-410A cilindro 25 lbs', 'Refrigerante', 'Chemours', NULL, '25 lbs', 180.00, 12, 'r410a_25lb.jpg', 1, '2025-06-13 11:59:01'),
(4, 'AC004', 'Condensador 2.5 Ton', 'Condensador para unidad de 2.5 toneladas', 'Condensadores', 'Carrier', NULL, '2.5 Ton', 850.00, 3, 'condensador_25ton.jpg', 1, '2025-06-13 11:59:01');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `rol` enum('admin','usuario') DEFAULT 'usuario',
  `activo` tinyint(1) DEFAULT 1,
  `fecha_creacion` datetime DEFAULT current_timestamp(),
  `ultimo_acceso` datetime DEFAULT NULL,
  `token_recuperacion` varchar(255) DEFAULT NULL,
  `token_expiracion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `usuario`, `password`, `nombre`, `email`, `rol`, `activo`, `fecha_creacion`, `ultimo_acceso`, `token_recuperacion`, `token_expiracion`) VALUES
(1, 'admin', '$2y$10$IrdUTzSSdPs4F3bVBmQj2uxv8zYZbSlr5EYu1DO0nOkms6A1eBxi2', 'Administrador SERVIPROCA', 'serviprocapanama@gmail.com', 'admin', 1, '2025-06-13 11:59:01', '2025-10-21 15:01:59', '38f61dcaa4606f5377d5beb9ff74d9a1e0ec3e93e5ef03b2f2b753cb65933ca4', '2025-08-07 18:57:31'),
(6, 'Jonny.mujica', '$2y$10$5R7LKlhqxjHdnnjAwsXTdOYo7hmSEBW8hPP0.QTP9zVTuUkVQ5hm6', 'Jonny Antonio Mujica ', 'jonny@gmail.com', 'admin', 1, '2025-08-13 16:50:33', NULL, NULL, NULL),
(7, 'Manuel Perez', '$2y$10$sHKhtF02.nCsRwRBcYgv7OZ9TA7.7VloP5vwc4Q0hUTJ7cKR16oAm', 'Manuel Alejandro Perez', '', 'admin', 1, '2025-08-21 11:23:11', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_facturas_completas`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_facturas_completas` (
`id` int(11)
,`numero_factura` varchar(20)
,`cliente_id` int(11)
,`fecha_factura` date
,`fecha_vencimiento` date
,`subtotal` decimal(10,2)
,`descuento` decimal(10,2)
,`itbms` decimal(10,2)
,`total` decimal(10,2)
,`estado` enum('pendiente','pagada','anulada')
,`metodo_pago` enum('efectivo','tarjeta','transferencia','cheque')
,`observaciones` text
,`usuario_id` int(11)
,`fecha_creacion` datetime
,`cliente_nombre` varchar(100)
,`cedula_ruc` varchar(20)
,`telefono` varchar(20)
,`email` varchar(100)
,`direccion` text
,`ciudad` varchar(50)
,`usuario_nombre` varchar(100)
,`items_count` bigint(21)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_productos_completa`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_productos_completa` (
`id` int(11)
,`codigo` varchar(50)
,`nombre` varchar(200)
,`descripcion` text
,`precio` decimal(10,2)
,`tipo` enum('producto','servicio','herramienta')
,`categoria` varchar(100)
,`marca` varchar(100)
,`modelo` varchar(100)
,`capacidad_btu` int(11)
,`capacidad_tons` decimal(5,2)
,`es_inverter` tinyint(1)
,`medidas` varchar(100)
,`peso` varchar(50)
,`stock` int(11)
,`stock_minimo` int(11)
,`ubicacion` varchar(100)
,`activo` tinyint(1)
,`fecha_creacion` datetime
,`nombre_completo` varchar(227)
,`estado_stock` varchar(10)
);

-- --------------------------------------------------------

--
-- Estructura Stand-in para la vista `vista_productos_repuestos`
-- (Véase abajo para la vista actual)
--
CREATE TABLE `vista_productos_repuestos` (
`producto_servicio_id` bigint(12)
,`nombre` varchar(200)
,`descripcion` mediumtext
,`precio_venta` decimal(10,2)
,`categoria` varchar(100)
,`tipo` varchar(11)
,`activo` tinyint(4)
);

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_facturas_completas`
--
DROP TABLE IF EXISTS `vista_facturas_completas`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_facturas_completas`  AS SELECT `f`.`id` AS `id`, `f`.`numero_factura` AS `numero_factura`, `f`.`cliente_id` AS `cliente_id`, `f`.`fecha_factura` AS `fecha_factura`, `f`.`fecha_vencimiento` AS `fecha_vencimiento`, `f`.`subtotal` AS `subtotal`, `f`.`descuento` AS `descuento`, `f`.`impuesto` AS `itbms`, `f`.`total` AS `total`, `f`.`estado` AS `estado`, `f`.`metodo_pago` AS `metodo_pago`, `f`.`observaciones` AS `observaciones`, `f`.`usuario_id` AS `usuario_id`, `f`.`fecha_creacion` AS `fecha_creacion`, `c`.`nombre` AS `cliente_nombre`, `c`.`cedula_ruc` AS `cedula_ruc`, `c`.`telefono` AS `telefono`, `c`.`email` AS `email`, `c`.`direccion` AS `direccion`, `c`.`ciudad` AS `ciudad`, `u`.`nombre` AS `usuario_nombre`, (select count(0) from `detalle_facturas` where `detalle_facturas`.`factura_id` = `f`.`id`) AS `items_count` FROM ((`facturas` `f` left join `clientes` `c` on(`f`.`cliente_id` = `c`.`id`)) left join `usuarios` `u` on(`f`.`usuario_id` = `u`.`id`)) ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_productos_completa`
--
DROP TABLE IF EXISTS `vista_productos_completa`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_productos_completa`  AS SELECT `p`.`id` AS `id`, `p`.`codigo` AS `codigo`, `p`.`nombre` AS `nombre`, `p`.`descripcion` AS `descripcion`, `p`.`precio` AS `precio`, `p`.`tipo` AS `tipo`, `p`.`categoria` AS `categoria`, `p`.`marca` AS `marca`, `p`.`modelo` AS `modelo`, `p`.`capacidad_btu` AS `capacidad_btu`, `p`.`capacidad_tons` AS `capacidad_tons`, `p`.`es_inverter` AS `es_inverter`, `p`.`medidas` AS `medidas`, `p`.`peso` AS `peso`, `p`.`stock` AS `stock`, `p`.`stock_minimo` AS `stock_minimo`, `p`.`ubicacion` AS `ubicacion`, `p`.`activo` AS `activo`, `p`.`fecha_creacion` AS `fecha_creacion`, CASE WHEN `p`.`capacidad_btu` is not null THEN concat(`p`.`nombre`,' - ',`p`.`capacidad_btu`,' BTU',if(`p`.`es_inverter`,' INVERTER','')) ELSE `p`.`nombre` END AS `nombre_completo`, CASE WHEN `p`.`stock` > `p`.`stock_minimo` THEN 'Disponible' WHEN `p`.`stock` = 0 THEN 'Sin Stock' ELSE 'Stock Bajo' END AS `estado_stock` FROM `productos_servicios` AS `p` ;

-- --------------------------------------------------------

--
-- Estructura para la vista `vista_productos_repuestos`
--
DROP TABLE IF EXISTS `vista_productos_repuestos`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vista_productos_repuestos`  AS SELECT `p`.`id` AS `producto_servicio_id`, `p`.`nombre` AS `nombre`, `p`.`descripcion` AS `descripcion`, `p`.`precio` AS `precio_venta`, `p`.`categoria` AS `categoria`, `p`.`tipo` AS `tipo`, `p`.`activo` AS `activo` FROM `productos_servicios` AS `p` WHERE `p`.`tipo` = 'producto'union all select `r`.`id` + 1000 AS `producto_servicio_id`,concat(`r`.`codigo`,' - ',`r`.`nombre`) AS `nombre`,`r`.`descripcion` AS `descripcion`,`r`.`precio_venta` AS `precio_venta`,`r`.`categoria` AS `categoria`,'repuesto' AS `tipo`,`r`.`activo` AS `activo` from `repuestos` `r` where `r`.`activo` = 1  ;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `calendario`
--
ALTER TABLE `calendario`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `capacidades_aires`
--
ALTER TABLE `capacidades_aires`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `capacidad` (`capacidad`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `configuracion_modulos`
--
ALTER TABLE `configuracion_modulos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_module` (`usuario_id`,`modulo`);

--
-- Indices de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_cotizacion` (`numero_cotizacion`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `detalle_aires_informe`
--
ALTER TABLE `detalle_aires_informe`
  ADD PRIMARY KEY (`id`),
  ADD KEY `informe_id` (`informe_id`);

--
-- Indices de la tabla `detalle_cotizaciones`
--
ALTER TABLE `detalle_cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cotizacion_id` (`cotizacion_id`),
  ADD KEY `repuesto_id` (`repuesto_id`),
  ADD KEY `idx_producto_servicio` (`producto_servicio_id`);

--
-- Indices de la tabla `detalle_facturas`
--
ALTER TABLE `detalle_facturas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `repuesto_id` (`repuesto_id`),
  ADD KEY `idx_detalle_factura` (`factura_id`),
  ADD KEY `idx_detalle_informe` (`informe_id`);

--
-- Indices de la tabla `facturas`
--
ALTER TABLE `facturas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero_factura` (`numero_factura`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `idx_facturas_cliente` (`cliente_id`),
  ADD KEY `idx_facturas_fecha` (`fecha_factura`),
  ADD KEY `idx_facturas_estado` (`estado`);

--
-- Indices de la tabla `imagenes_informe`
--
ALTER TABLE `imagenes_informe`
  ADD PRIMARY KEY (`id`),
  ADD KEY `informe_id` (`informe_id`);

--
-- Indices de la tabla `informes`
--
ALTER TABLE `informes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cliente_id` (`cliente_id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `marca_aire_id` (`marca_aire_id`),
  ADD KEY `capacidad_aire_id` (`capacidad_aire_id`),
  ADD KEY `modelo_aire_id` (`modelo_aire_id`),
  ADD KEY `idx_informes_estado_pago` (`estado_pago`);

--
-- Indices de la tabla `marcas_aires`
--
ALTER TABLE `marcas_aires`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `modelos_aires`
--
ALTER TABLE `modelos_aires`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `productos_servicios`
--
ALTER TABLE `productos_servicios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_codigo` (`codigo`),
  ADD KEY `idx_marca` (`marca`);

--
-- Indices de la tabla `repuestos`
--
ALTER TABLE `repuestos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `calendario`
--
ALTER TABLE `calendario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `capacidades_aires`
--
ALTER TABLE `capacidades_aires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `configuracion_modulos`
--
ALTER TABLE `configuracion_modulos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `detalle_aires_informe`
--
ALTER TABLE `detalle_aires_informe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `detalle_cotizaciones`
--
ALTER TABLE `detalle_cotizaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT de la tabla `detalle_facturas`
--
ALTER TABLE `detalle_facturas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `facturas`
--
ALTER TABLE `facturas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `imagenes_informe`
--
ALTER TABLE `imagenes_informe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `informes`
--
ALTER TABLE `informes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT de la tabla `marcas_aires`
--
ALTER TABLE `marcas_aires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT de la tabla `modelos_aires`
--
ALTER TABLE `modelos_aires`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `productos_servicios`
--
ALTER TABLE `productos_servicios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT de la tabla `repuestos`
--
ALTER TABLE `repuestos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `calendario`
--
ALTER TABLE `calendario`
  ADD CONSTRAINT `calendario_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `calendario_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD CONSTRAINT `clientes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `configuracion_modulos`
--
ALTER TABLE `configuracion_modulos`
  ADD CONSTRAINT `configuracion_modulos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD CONSTRAINT `cotizaciones_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `cotizaciones_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `detalle_aires_informe`
--
ALTER TABLE `detalle_aires_informe`
  ADD CONSTRAINT `detalle_aires_informe_ibfk_1` FOREIGN KEY (`informe_id`) REFERENCES `informes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `detalle_cotizaciones`
--
ALTER TABLE `detalle_cotizaciones`
  ADD CONSTRAINT `detalle_cotizaciones_ibfk_1` FOREIGN KEY (`cotizacion_id`) REFERENCES `cotizaciones` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_cotizaciones_ibfk_2` FOREIGN KEY (`repuesto_id`) REFERENCES `repuestos` (`id`);

--
-- Filtros para la tabla `detalle_facturas`
--
ALTER TABLE `detalle_facturas`
  ADD CONSTRAINT `detalle_facturas_ibfk_1` FOREIGN KEY (`factura_id`) REFERENCES `facturas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detalle_facturas_ibfk_2` FOREIGN KEY (`repuesto_id`) REFERENCES `repuestos` (`id`),
  ADD CONSTRAINT `fk_detalle_informe` FOREIGN KEY (`informe_id`) REFERENCES `informes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `facturas`
--
ALTER TABLE `facturas`
  ADD CONSTRAINT `facturas_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `facturas_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `imagenes_informe`
--
ALTER TABLE `imagenes_informe`
  ADD CONSTRAINT `imagenes_informe_ibfk_1` FOREIGN KEY (`informe_id`) REFERENCES `informes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `informes`
--
ALTER TABLE `informes`
  ADD CONSTRAINT `informes_ibfk_1` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `informes_ibfk_2` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `informes_ibfk_3` FOREIGN KEY (`marca_aire_id`) REFERENCES `marcas_aires` (`id`),
  ADD CONSTRAINT `informes_ibfk_4` FOREIGN KEY (`capacidad_aire_id`) REFERENCES `capacidades_aires` (`id`),
  ADD CONSTRAINT `informes_ibfk_5` FOREIGN KEY (`modelo_aire_id`) REFERENCES `modelos_aires` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
