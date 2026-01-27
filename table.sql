CREATE DATABASE IF NOT EXISTS blogManagement;
USE blogManagement;

CREATE TABLE user(
    id int PRIMARY KEY AUTO_INCREMENT,
    username varchar(50) NOT NULL,
    email varchar(100) NOT NULL UNIQUE,
    password varchar(255) NOT NULL,
    created_at timestamp DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE blog(
    id int PRIMARY KEY AUTO_INCREMENT,
    user_id int,
    title varchar(200) NOT NULL,
    content TEXT NOT NULL,
    thumbnail_url varchar(255),

    created_at timestamp DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id)
);

CREATE TABLE blog_image(
    id int PRIMARY KEY AUTO_INCREMENT,
    blog_id int,
    public_id varchar(100) NOT NULL, 
    image_path varchar(255) NOT NULL,
    created_at timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (blog_id) REFERENCES blog(id)
);

CREATE TABLE comment(
    id int PRIMARY KEY AUTO_INCREMENT,
    blog_id int,
    user_id int,
    content TEXT NOT NULL,
    created_at timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (blog_id) REFERENCES blog(id),
    FOREIGN KEY (user_id) REFERENCES user(id)
);
