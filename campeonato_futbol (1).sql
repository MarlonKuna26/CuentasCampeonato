-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 03-12-2025 a las 21:59:43
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `campeonato_futbol`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipos`
--

CREATE TABLE `equipos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `categoria` enum('VARONES_GRUPO_1','VARONES_GRUPO_2','MUJERES') NOT NULL,
  `nota` text DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `equipos`
--

INSERT INTO `equipos` (`id`, `nombre`, `categoria`, `nota`, `fecha_creacion`) VALUES
(1, 'Arte y Logos Mu', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(2, 'Monterey', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(3, 'Amigas del Balón Mu', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(4, 'Racing Mu', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(5, '24 de Mayo', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(6, 'Cevallos TV Live Mu', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(7, 'Santo Domingo Mu', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(8, 'Águilas FC', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(9, 'Fénix FC Mujeres', 'MUJERES', 'Equipo femenino', '2025-12-03 20:33:30'),
(10, 'Arte y Logos', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(11, 'Solo Panas', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(12, 'Cevallos TV Live', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(13, 'Racing', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(14, 'Familia S', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(15, 'Chiquitos Fritadores', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(16, 'Sporting Delta', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(17, 'Los Warritos', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(18, 'Santos FC', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(19, 'Los Egoístas', 'VARONES_GRUPO_1', 'Equipo masculino', '2025-12-03 20:33:49'),
(20, 'The Big Boys', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(21, 'Calzado GOSS', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(22, 'Pollos', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(23, 'Santo Domingo', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(24, 'Insanos FC', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(25, 'SF City', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(26, 'Internazionale', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(27, 'Draco FC', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(28, 'PSG', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05'),
(29, 'Gigalat', 'VARONES_GRUPO_2', 'Equipo masculino', '2025-12-03 20:34:05');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos`
--

CREATE TABLE `movimientos` (
  `id` int(11) NOT NULL,
  `semana_id` int(11) NOT NULL,
  `equipo_id` int(11) NOT NULL,
  `tipo` enum('INGRESO','DEUDA') NOT NULL,
  `concepto` varchar(255) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `movimientos`
--

INSERT INTO `movimientos` (`id`, `semana_id`, `equipo_id`, `tipo`, `concepto`, `monto`, `imagen`, `fecha_creacion`) VALUES
(1, 1, 28, 'INGRESO', 'primera semana', 10.00, NULL, '2025-12-03 20:42:22'),
(2, 1, 27, 'INGRESO', 'abitraje', 10.00, NULL, '2025-12-03 20:42:47'),
(4, 1, 18, 'INGRESO', 'abitraje', 11.00, NULL, '2025-12-03 20:46:05'),
(5, 1, 14, 'INGRESO', 'abitraje pago 8 ese dia y me pago 2 la siguiente semana', 10.00, NULL, '2025-12-03 20:46:53'),
(6, 1, 11, 'INGRESO', 'abitraje', 10.00, NULL, '2025-12-03 20:47:52'),
(7, 1, 11, 'DEUDA', 'en el primer partido me quedo debiendo de una roja de gabriel alvarez', 1.00, NULL, '2025-12-03 20:52:30'),
(8, 1, 12, 'INGRESO', 'abitraje', 10.00, NULL, '2025-12-03 20:54:19'),
(9, 1, 12, 'INGRESO', 'abitraje', 10.00, NULL, '2025-12-03 20:56:16'),
(10, 1, 12, 'INGRESO', 'abitraje', 10.00, NULL, '2025-12-03 20:56:46');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `semanas`
--

CREATE TABLE `semanas` (
  `id` int(11) NOT NULL,
  `numero_semana` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `fecha_inicio` date DEFAULT NULL,
  `fecha_fin` date DEFAULT NULL,
  `activa` tinyint(1) DEFAULT 0,
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `semanas`
--

INSERT INTO `semanas` (`id`, `numero_semana`, `nombre`, `fecha_inicio`, `fecha_fin`, `activa`, `fecha_creacion`) VALUES
(1, 1, 'Semana 1', '2025-10-24', '2025-10-26', 0, '2025-12-03 20:34:21'),
(2, 2, 'Semana 2', '2025-10-31', '2026-01-02', 0, '2025-12-03 20:34:21'),
(3, 3, 'Semana 3', '2025-11-07', '2025-11-09', 0, '2025-12-03 20:34:21'),
(4, 4, 'Semana 4', '2025-11-14', '2025-11-16', 0, '2025-12-03 20:34:21'),
(5, 5, 'Semana 5', '2025-11-21', '2025-11-23', 0, '2025-12-03 20:34:21'),
(6, 6, 'Semana 6', '2025-11-28', '2025-11-30', 1, '2025-12-03 20:34:21');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `equipos`
--
ALTER TABLE `equipos`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `movimientos`
--
ALTER TABLE `movimientos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_movimientos_semana` (`semana_id`),
  ADD KEY `idx_movimientos_equipo` (`equipo_id`);

--
-- Indices de la tabla `semanas`
--
ALTER TABLE `semanas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_semanas_activa` (`activa`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `equipos`
--
ALTER TABLE `equipos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT de la tabla `movimientos`
--
ALTER TABLE `movimientos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `semanas`
--
ALTER TABLE `semanas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `movimientos`
--
ALTER TABLE `movimientos`
  ADD CONSTRAINT `movimientos_ibfk_1` FOREIGN KEY (`semana_id`) REFERENCES `semanas` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `movimientos_ibfk_2` FOREIGN KEY (`equipo_id`) REFERENCES `equipos` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
