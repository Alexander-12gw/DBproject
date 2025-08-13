-- Create database
CREATE DATABASE ComputerStore;
GO

USE ComputerStore;
GO

-- Users table
CREATE TABLE Users (
    UserID INT IDENTITY(1,1) PRIMARY KEY,
    Username NVARCHAR(50) NOT NULL UNIQUE,
    Password NVARCHAR(255) NOT NULL,
    Email NVARCHAR(100) NOT NULL UNIQUE,
    FullName NVARCHAR(100),
    Address NVARCHAR(255),
    CreatedAt DATETIME DEFAULT GETDATE()
);

-- Products table
CREATE TABLE Products (
    ProductID INT IDENTITY(1,1) PRIMARY KEY,
    Name NVARCHAR(100) NOT NULL,
    Description NVARCHAR(MAX),
    Price DECIMAL(10, 2) NOT NULL,
    Stock INT NOT NULL DEFAULT 0,
    ImageURL NVARCHAR(255),
    Category NVARCHAR(50),
    CreatedAt DATETIME DEFAULT GETDATE()
);

-- Orders table
CREATE TABLE Orders (
    OrderID INT IDENTITY(1,1) PRIMARY KEY,
    UserID INT NOT NULL,
    OrderDate DATETIME DEFAULT GETDATE(),
    TotalAmount DECIMAL(10, 2) NOT NULL,
    Status NVARCHAR(20) DEFAULT 'Pending',
    ShippingAddress NVARCHAR(255) NOT NULL
);

-- OrderItems table
CREATE TABLE OrderItems (
    OrderItemID INT IDENTITY(1,1) PRIMARY KEY,
    OrderID INT FOREIGN KEY REFERENCES Orders(OrderID),
    ProductID INT FOREIGN KEY REFERENCES Products(ProductID),
    Quantity INT NOT NULL,
    Price DECIMAL(10, 2) NOT NULL
);

-- Insert sample admin user
-- Insert sample admin user
INSERT INTO Users (Username, Password, Email, FullName, IsAdmin)
VALUES ('admin', '$2y$10$EXAMPLEHASH', 'admin@example.com', 'Admin User', 1);



-- Insert sample products
INSERT INTO Products (Name, Description, Price, Stock , ImageURL)
VALUES 
('ROG Strix G18', '18-inch gaming laptop with Intel Core i9-13980HX and NVIDIA GeForce RTX 4080', $1349, 15 , 'images/rog-strix-g18.jpg'),
('ROG Strix G16', '16-inch gaming laptop with Intel Core i7-13650HX and NVIDIA GeForce RTX 4070', $1149, 15 , 'images/rog-strix-g16.jpg'),
('Rog flow x 13', 'Ultra-slim 16-inch gaming laptop with Nebula HDR Display', $999, 15 , 'images/rog-flow-x13.jpg'),
('ROG ZEPHYRUS G14', 'Ultra-slim 16-inch gaming laptop with Nebula HDR Display', $3199, 15 , 'images/rog-zephyrus-m16.jpg');



INSERT INTO Products (Name , Description , Price , Stock , ImageURL)
VALUES
('ROG STIRX SCAR 16 ','16-inch gaming laptop with  NVIDIA RTX 5090 ' , $4099 , 15 , 'images/rog-scar16.jpg'),
('ROG Strix G16-G614JU-2025','16-inch gaming laptop with NVIDIA RTX 4050- ' , $1149  , 15 , 'images/rog-g16.jpg'),
('MSI CROSSHAIR 17 HX','17-inch gaming laptop with NVIDIA® GeForce RTX™ 5070 ' , $1599 , 15 , 'images/msi-crosshair-16.jpg'),
('MSI Vector 16 HX','18-inch gaming laptop with NVIDIA RTX 5080-GDDR7 16GB' , $3099 , 15 , 'images/msi-vechtor.jpg'),
('MSI Raider 18 HX','18-inch gaming laptop with NVIDIA RTX 5080-GDDR7 16GB ' ,$3699 , 15 , 'images/msi-raider.jpg');


INSERT INTO Products (Name , Description , Price , Stock , ImageURL)
VALUES
('MSI Raider A18 HX' , '18-inch gaming laptop with  NVIDIA RTX 5090 ' , $4299 , 15 , 'images/msi-raider-a16.jpg'),
('MSI Vector 16 HX' , '16-inch gaming laptop with NVIDIA RTX 5080 ' ,$2799 , 15 , 'images/msi-vechtor-16.jpg'),
('MSI MSI KANTANA 17' , '17.3-inch gaming laptop with  NVIDIA RTX 4050 ' , $1149 , 15 , 'images/msi-katana.jpg');



INSERT INTO Products (Name , Description , Price , Stock , Image , Category)
VALUES
('ROG Hyperion GR701 BTF','ROG Hyperion GR701 BTF Edition E-ATX computer case',$489,15,'images/dk1.jpg','Desktop'),
('ROG Z11 Cash Black ','Mini-ITX/DTX Mid-Tower PC Gaming case with Patented 11° Tilt Design',$290,15,'images/dk2.jpg','Desktop'),
('AROG Strix Helios Black','ATX/EATX mid-tower gaming case with tempered glass',$279,15,'images/dk3.jpg','Desktop'),
('ProArt PA602','E-ATX computer case, 420 mm radiator support',$279,15,'images/dk4.jpg','Desktop'),
('TUF Gaming GT501 White','case supports up to EATX with metal front panel',$165,15,'images/dk5.jpg','Desktop'),    
('TUF Gaming GT501 black','case supports up to EATX with metal front panel',$155,15,'images/dk6	.jpg','Desktop'),
('Aula H510','E-ATX computer case, 420 mm radiator support',$279,15,'images/as1.jpg','Accessories'),
('Aula F808','E-ATX computer case, 420 mm radiator support',$279,15,'images/as2.jpg','Accessories'),
('Aula H512','E-ATX computer case, 420 mm radiator support',$279,15,'images/as3.jpg','Accessories'),
('Asus ROG Delta S Wireless Lightweight','E-ATX computer case, 420 mm radiator support',$149,15,'images/as4.jpg','Accessories'),
('KRAKEN-V2-KITTY-BK-2Y','E-ATX computer case, 420 mm radiator support',$141,15,'images/as5.jpg','Accessories'),
('KRAKEN-V2-BT-KITTY-QZ-2Y','E-ATX computer case, 420 mm radiator support',$147,15,'images/as6.jpg','Accessories'),
('Asus RA07 TUF K3 Gen II','E-ATX computer case, 420 mm radiator support',$75,15,'images/as7.jpg','Accessories'),
('Asus ROG Claymore II','E-ATX computer case, 420 mm radiator support',$215,15,'images/as8.jpg','Accessories'),
('KB-ORNATAV3-EN-2Y','E-ATX computer case, 420 mm radiator support',$105,15,'images/as9.jpg','Accessories');
