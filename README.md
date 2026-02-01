# Payment Management Docs

## Summary 
This project is designed for managing orders and payments.

## installation
- git clone repo
- cd repo
- copy .env.example to .env and update config of db 
- composer install 
- php artisan key:generate
- php artisan migrate --db:seed
- php artisan serve

You can find the Postman collection for testing the API here:  
[`Payment-management.postman_collection.json`](Docs/postman/Payment-managment.postman_collection.json)


## Payment Gateway extensibility
The project is designed to easily add new payment gateways using Strategy and Factory design patterns

1. create a new class - [`StripeGateway`](app/Service/Payment/StripeGateway.php)
   - implementing [`PaymentGatewayInterface.php`](app/Service/Payment/PaymentGatewayInterface.php)
2. update enum with new payment gateway - [`PaymentGateway.php`](app/Enums/PaymentGateway.php)
3. update configuration file  - [`payment.php`](config/payment.php) by adding new class for payments 
   - and add gateway configuration keys and we can change status and active or deactivate the payment gateway 
4.  add the payment gateway api url and secret key in env file  



## Note
- The project is formatted using **Pint** for code quality and consistency.
- The project uses **Rector** for automatic refactoring.
- Used pest for unit test and feature test.
- there is 2 scripts for code quality  `composer fix ` , `composer ci` and to run tests 
