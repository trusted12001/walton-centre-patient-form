/* Database/03_procs.sql */
USE WaltonNeuromodDB;
GO

-- Helper: to compute accurate age as of today
-- inline inside procedures

/* CREATE */
IF OBJECT_ID('dbo.spForm_Create', 'P') IS NOT NULL DROP PROCEDURE dbo.spForm_Create;
GO
CREATE PROCEDURE dbo.spForm_Create
    @first_name NVARCHAR(100),
    @surname    NVARCHAR(100),
    @dob        DATE,
    @q1  INT,
    @q2  INT, @q3 INT, @q4 INT, @q5 INT, @q6 INT, @q7 INT,
    @q8  INT, @q9 INT, @q10 INT, @q11 INT, @q12 INT
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        DECLARE @age INT =
            DATEDIFF(YEAR, @dob, CAST(GETUTCDATE() AS DATE))
            - CASE WHEN (DATEFROMPARTS(YEAR(GETUTCDATE()), MONTH(@dob), DAY(@dob)) > CAST(GETUTCDATE() AS DATE)) THEN 1 ELSE 0 END;

        IF @age < 0
            THROW 50001, 'Invalid date of birth (age < 0).', 1;

        -- Validate ranges (light guard; table CHECKs also enforce)
        IF @q1  NOT BETWEEN 0 AND 100 THROW 50002, 'q1 out of range', 1;
        IF @q2  NOT BETWEEN 0 AND 10  THROW 50003, 'q2 out of range', 1;
        IF @q3  NOT BETWEEN 0 AND 10  THROW 50004, 'q3 out of range', 1;
        IF @q4  NOT BETWEEN 0 AND 10  THROW 50005, 'q4 out of range', 1;
        IF @q5  NOT BETWEEN 0 AND 10  THROW 50006, 'q5 out of range', 1;
        IF @q6  NOT BETWEEN 0 AND 10  THROW 50007, 'q6 out of range', 1;
        IF @q7  NOT BETWEEN 0 AND 10  THROW 50008, 'q7 out of range', 1;
        IF @q8  NOT BETWEEN 0 AND 10  THROW 50009, 'q8 out of range', 1;
        IF @q9  NOT BETWEEN 0 AND 10  THROW 50010, 'q9 out of range', 1;
        IF @q10 NOT BETWEEN 0 AND 10  THROW 50011, 'q10 out of range', 1;
        IF @q11 NOT BETWEEN 0 AND 10  THROW 50012, 'q11 out of range', 1;
        IF @q12 NOT BETWEEN 0 AND 10  THROW 50013, 'q12 out of range', 1;

        DECLARE @total INT = @q2 + @q3 + @q4 + @q5 + @q6 + @q7 + @q8 + @q9 + @q10 + @q11 + @q12;

        INSERT INTO dbo.Forms
        (
            first_name, surname, dob, age,
            q1,q2,q3,q4,q5,q6,q7,q8,q9,q10,q11,q12,
            total_score
        )
        VALUES
        (
            @first_name, @surname, @dob, @age,
            @q1,@q2,@q3,@q4,@q5,@q6,@q7,@q8,@q9,@q10,@q11,@q12,
            @total
        );

        SELECT CAST(SCOPE_IDENTITY() AS INT) AS new_id;
    END TRY
    BEGIN CATCH
        DECLARE @msg NVARCHAR(4000) = ERROR_MESSAGE();
        ;THROW 51000, @msg, 1;
    END CATCH
END
GO

/* LIST (for admin table) */
IF OBJECT_ID('dbo.spForm_List', 'P') IS NOT NULL DROP PROCEDURE dbo.spForm_List;
GO
CREATE PROCEDURE dbo.spForm_List
AS
BEGIN
    SET NOCOUNT ON;
    SELECT
        id,
        submitted_at,
        first_name,
        surname,
        age,
        dob,
        total_score
    FROM dbo.Forms
    ORDER BY submitted_at DESC;
END
GO

/* GET (by id) */
IF OBJECT_ID('dbo.spForm_Get', 'P') IS NOT NULL DROP PROCEDURE dbo.spForm_Get;
GO
CREATE PROCEDURE dbo.spForm_Get
    @id INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT *
    FROM dbo.Forms
    WHERE id = @id;
END
GO

/* UPDATE */
IF OBJECT_ID('dbo.spForm_Update', 'P') IS NOT NULL DROP PROCEDURE dbo.spForm_Update;
GO
CREATE PROCEDURE dbo.spForm_Update
    @id         INT,
    @first_name NVARCHAR(100),
    @surname    NVARCHAR(100),
    @dob        DATE,
    @q1  INT,
    @q2  INT, @q3 INT, @q4 INT, @q5 INT, @q6 INT, @q7 INT,
    @q8  INT, @q9 INT, @q10 INT, @q11 INT, @q12 INT
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        IF NOT EXISTS (SELECT 1 FROM dbo.Forms WHERE id = @id)
            THROW 50020, 'Record not found.', 1;

        DECLARE @age INT =
            DATEDIFF(YEAR, @dob, CAST(GETUTCDATE() AS DATE))
            - CASE WHEN (DATEFROMPARTS(YEAR(GETUTCDATE()), MONTH(@dob), DAY(@dob)) > CAST(GETUTCDATE() AS DATE)) THEN 1 ELSE 0 END;

        IF @age < 0
            THROW 50021, 'Invalid date of birth (age < 0).', 1;

        -- Validate ranges
        IF @q1  NOT BETWEEN 0 AND 100 THROW 50022, 'q1 out of range', 1;
        IF @q2  NOT BETWEEN 0 AND 10  THROW 50023, 'q2 out of range', 1;
        IF @q3  NOT BETWEEN 0 AND 10  THROW 50024, 'q3 out of range', 1;
        IF @q4  NOT BETWEEN 0 AND 10  THROW 50025, 'q4 out of range', 1;
        IF @q5  NOT BETWEEN 0 AND 10  THROW 50026, 'q5 out of range', 1;
        IF @q6  NOT BETWEEN 0 AND 10  THROW 50027, 'q6 out of range', 1;
        IF @q7  NOT BETWEEN 0 AND 10  THROW 50028, 'q7 out of range', 1;
        IF @q8  NOT BETWEEN 0 AND 10  THROW 50029, 'q8 out of range', 1;
        IF @q9  NOT BETWEEN 0 AND 10  THROW 50030, 'q9 out of range', 1;
        IF @q10 NOT BETWEEN 0 AND 10  THROW 50031, 'q10 out of range', 1;
        IF @q11 NOT BETWEEN 0 AND 10  THROW 50032, 'q11 out of range', 1;
        IF @q12 NOT BETWEEN 0 AND 10  THROW 50033, 'q12 out of range', 1;

        DECLARE @total INT = @q2 + @q3 + @q4 + @q5 + @q6 + @q7 + @q8 + @q9 + @q10 + @q11 + @q12;

        UPDATE dbo.Forms
        SET
            first_name  = @first_name,
            surname     = @surname,
            dob         = @dob,
            age         = @age,
            q1 = @q1, q2 = @q2, q3 = @q3, q4 = @q4, q5 = @q5, q6 = @q6,
            q7 = @q7, q8 = @q8, q9 = @q9, q10 = @q10, q11 = @q11, q12 = @q12,
            total_score = @total
        WHERE id = @id;

        SELECT @id AS updated_id;
    END TRY
    BEGIN CATCH
        DECLARE @msg NVARCHAR(4000) = ERROR_MESSAGE();
        ;THROW 51001, @msg, 1;
    END CATCH
END
GO

/* DELETE */
IF OBJECT_ID('dbo.spForm_Delete', 'P') IS NOT NULL DROP PROCEDURE dbo.spForm_Delete;
GO
CREATE PROCEDURE dbo.spForm_Delete
    @id INT
AS
BEGIN
    SET NOCOUNT ON;

    BEGIN TRY
        DELETE FROM dbo.Forms WHERE id = @id;
        SELECT @id AS deleted_id;
    END TRY
    BEGIN CATCH
        DECLARE @msg NVARCHAR(4000) = ERROR_MESSAGE();
        ;THROW 51002, @msg, 1;
    END CATCH
END
GO
