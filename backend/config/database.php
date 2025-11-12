<?php

/**
 * Delipayroll Backend - Database Configuration
 *
 * Configuración de conexión a la base de datos MySQL
 */

class Database
{
  // Configuración de la base de datos
  private $host = "delitrack_bddelipayroll";
  private $port = "3306";
  private $db_name = "payroll";
  private $username = "adminpayroll";
  private $password = "34976534e3b60410ff86";
  private $charset = "utf8mb4";


  public $conn;

  /**
   * Obtener conexión a la base de datos
   */
  public function getConnection()
  {
    $this->conn = null;

    try {
      $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
      $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ];

      $this->conn = new PDO($dsn, $this->username, $this->password, $options);
    } catch (PDOException $exception) {
      echo "Error de conexión: " . $exception->getMessage();
    }

    return $this->conn;
  }

  /**
   * Crear la base de datos y las tablas si no existen
   */
  public function createDatabase()
  {
    try {
      // Conectar sin especificar base de datos
      $dsn = "mysql:host=" . $this->host . ";port=" . $this->port . ";charset=" . $this->charset;
      $pdo = new PDO($dsn, $this->username, $this->password);
      $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

      // Crear base de datos si no existe
      $sql = "CREATE DATABASE IF NOT EXISTS `{$this->db_name}` 
                    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
      $pdo->exec($sql);

      // Usar la base de datos
      $pdo->exec("USE `{$this->db_name}`");

      // Crear tabla de trabajadores
      $sql = "CREATE TABLE IF NOT EXISTS workers (
                id INT AUTO_INCREMENT PRIMARY KEY,
                worker_id VARCHAR(50) UNIQUE NOT NULL,
                name VARCHAR(255) NOT NULL,
                address TEXT NOT NULL,
                phone VARCHAR(20) NOT NULL,
                birthdate DATE NOT NULL,
                position VARCHAR(100) NOT NULL,
                start_date DATE NOT NULL,
                office ENUM('Dallas', 'Bissonnet', 'West') NOT NULL DEFAULT 'Dallas',
                emergency_contact VARCHAR(255),
                additional_info TEXT,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_worker_id (worker_id),
                INDEX idx_status (status),
                INDEX idx_office (office),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
      $pdo->exec($sql);

      // Crear tabla de documentos
      $sql = "CREATE TABLE IF NOT EXISTS documents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                document_id VARCHAR(50) UNIQUE NOT NULL,
                worker_id VARCHAR(50) NOT NULL,
                week_year VARCHAR(10) NOT NULL,
                timecard_file VARCHAR(255),
                timecard_size INT,
                timecard_uploaded_at TIMESTAMP NULL,
                summary_file VARCHAR(255),
                summary_size INT,
                summary_uploaded_at TIMESTAMP NULL,
                payment_file VARCHAR(255),
                payment_size INT,
                payment_uploaded_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (worker_id) REFERENCES workers(worker_id) ON DELETE CASCADE,
                INDEX idx_document_id (document_id),
                INDEX idx_worker_id (worker_id),
                INDEX idx_week_year (week_year),
                INDEX idx_created_at (created_at),
                UNIQUE KEY unique_worker_week (worker_id, week_year)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
      $pdo->exec($sql);

      // Crear tabla de manuales
      $sql = "CREATE TABLE IF NOT EXISTS manuals (
                id INT AUTO_INCREMENT PRIMARY KEY,
                manual_id VARCHAR(50) UNIQUE NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT,
                file_name VARCHAR(255) NOT NULL,
                file_size INT NOT NULL,
                file_path VARCHAR(500) NOT NULL,
                is_active BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_manual_id (manual_id),
                INDEX idx_is_active (is_active),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
      $pdo->exec($sql);

      // Crear tabla de actividad (para el log de actividades)
      $sql = "CREATE TABLE IF NOT EXISTS activity_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                activity_type ENUM('worker', 'document', 'manual') NOT NULL,
                action ENUM('create', 'update', 'delete', 'upload') NOT NULL,
                entity_id VARCHAR(50) NOT NULL,
                description TEXT NOT NULL,
                metadata JSON,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_activity_type (activity_type),
                INDEX idx_action (action),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
      $pdo->exec($sql);

      return true;
    } catch (PDOException $exception) {
      echo "Error creando base de datos: " . $exception->getMessage();
      return false;
    }
  }
}

// Configuración de la aplicación
class Config
{
  // Configuración de archivos
  public const MAX_FILE_SIZE = 10485760; // 10MB
  public const ALLOWED_EXTENSIONS = ['pdf'];
  public const UPLOAD_PATH = __DIR__ . '/../uploads/';
  public const DOCUMENTS_PATH = self::UPLOAD_PATH . 'documents/';
  public const MANUALS_PATH = self::UPLOAD_PATH . 'manuals/';

  // Configuración de respuestas API
  public const API_VERSION = '1.0.0';
  public const API_SUCCESS = 'success';
  public const API_ERROR = 'error';

  // Configuración de timezone
  public const TIMEZONE = 'America/Bogota';

  // Headers CORS
  public static function setCorsHeaders()
  {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
    header("Content-Type: application/json; charset=UTF-8");

    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
      http_response_code(200);
      exit();
    }
  }

  // Configurar timezone
  public static function setTimezone()
  {
    date_default_timezone_set(self::TIMEZONE);
  }

  // Generar ID único
  public static function generateId($prefix = '')
  {
    $timestamp = base_convert(time(), 10, 36);
    $random = base_convert(mt_rand(10000, 99999), 10, 36);
    return $prefix ? $prefix . '_' . $timestamp . '_' . $random : $timestamp . '_' . $random;
  }
}

// Inicializar configuración
Config::setTimezone();
Config::setCorsHeaders();
