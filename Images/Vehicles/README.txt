Put your vehicle photos in this folder and save the relative path in products.image_url.

Examples:
- Images/Vehicles/bmw-m4.jpg
- Images/Vehicles/g63-front.webp
- Images/Vehicles/porsche-911.png

Example SQL:
UPDATE products SET image_url = 'Images/Vehicles/bmw-m4.jpg' WHERE id = 1;
UPDATE products SET image_url = 'Images/Vehicles/g63-front.webp' WHERE id = 2;

You can also store a full remote URL instead:
UPDATE products SET image_url = 'https://example.com/cars/bmw-m4.jpg' WHERE id = 1;
