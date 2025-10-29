/* Database/01_create_db.sql */
IF DB_ID('WaltonNeuromodDB') IS NULL
BEGIN
    CREATE DATABASE WaltonNeuromodDB;
END
GO

USE WaltonNeuromodDB;
GO
