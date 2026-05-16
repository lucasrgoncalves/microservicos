CREATE DATABASE IF NOT EXISTS users_service;
CREATE DATABASE IF NOT EXISTS orders_service;
CREATE DATABASE IF NOT EXISTS dashboard_app;

GRANT ALL PRIVILEGES ON users_service.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON orders_service.* TO 'root'@'%';
GRANT ALL PRIVILEGES ON dashboard_app.* TO 'root'@'%';
FLUSH PRIVILEGES;
