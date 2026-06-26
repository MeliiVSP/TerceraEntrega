

DROP TABLE IF EXISTS videojuegos;

CREATE TABLE videojuegos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rank_num INT,
    name VARCHAR(255),
    platform VARCHAR(50),
    year INT,
    genre VARCHAR(100),
    publisher VARCHAR(255),
    na_sales DECIMAL(10,2),
    eu_sales DECIMAL(10,2),
    jp_sales DECIMAL(10,2),
    other_sales DECIMAL(10,2),
    global_sales DECIMAL(10,2)
);