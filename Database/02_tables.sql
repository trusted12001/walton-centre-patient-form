/* Database/02_tables.sql */
USE WaltonNeuromodDB;
GO

-- Drop existing table if you need a clean run (comment out in production)
-- IF OBJECT_ID('dbo.Forms', 'U') IS NOT NULL DROP TABLE dbo.Forms;
-- GO

CREATE TABLE dbo.Forms
(
    id            INT IDENTITY(1,1) CONSTRAINT PK_Forms PRIMARY KEY,
    first_name    NVARCHAR(100) NOT NULL,
    surname       NVARCHAR(100) NOT NULL,
    dob           DATE          NOT NULL,
    age           INT           NOT NULL,    -- also recomputed server-side in SPs
    q1            INT           NOT NULL,    -- 0..100
    q2            INT           NOT NULL,    -- 0..10
    q3            INT           NOT NULL,
    q4            INT           NOT NULL,
    q5            INT           NOT NULL,
    q6            INT           NOT NULL,
    q7            INT           NOT NULL,
    q8            INT           NOT NULL,
    q9            INT           NOT NULL,
    q10           INT           NOT NULL,
    q11           INT           NOT NULL,
    q12           INT           NOT NULL,
    total_score   INT           NOT NULL,    -- sum of q2..q12 (server recomputes)
    submitted_at  DATETIME2     NOT NULL CONSTRAINT DF_Forms_submitted_at DEFAULT (SYSUTCDATETIME())
);
GO

/* Basic data validation using CHECK constraints */
ALTER TABLE dbo.Forms WITH NOCHECK
ADD CONSTRAINT CK_Forms_Q1_Range  CHECK (q1  BETWEEN 0 AND 100),
    CONSTRAINT CK_Forms_Q2_Range  CHECK (q2  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q3_Range  CHECK (q3  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q4_Range  CHECK (q4  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q5_Range  CHECK (q5  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q6_Range  CHECK (q6  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q7_Range  CHECK (q7  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q8_Range  CHECK (q8  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q9_Range  CHECK (q9  BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q10_Range CHECK (q10 BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q11_Range CHECK (q11 BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Q12_Range CHECK (q12 BETWEEN 0 AND 10),
    CONSTRAINT CK_Forms_Age_Positive CHECK (age >= 0),
    CONSTRAINT CK_Forms_Total_Positive CHECK (total_score >= 0);
GO


/* Helpful indexes for admin listing and quick lookups */
CREATE INDEX IX_Forms_SubmittedAt ON dbo.Forms (submitted_at DESC);
CREATE INDEX IX_Forms_Name ON dbo.Forms (surname, first_name);
GO

IF OBJECT_ID('dbo.spForm_Update', 'P') IS NOT NULL
  DROP PROCEDURE dbo.spForm_Update;
GO
CREATE PROCEDURE dbo.spForm_Update
  @id INT,
  @first_name NVARCHAR(100),
  @surname NVARCHAR(100),
  @dob DATE
AS
BEGIN
  SET NOCOUNT ON;

  -- 1) Update only demographic fields + age
  UPDATE dbo.Forms
  SET first_name = @first_name,
      surname    = @surname,
      dob        = @dob,
      age        = DATEDIFF(YEAR, @dob, CAST(GETDATE() AS DATE))
                   - CASE WHEN (DATEFROMPARTS(YEAR(GETDATE()), MONTH(@dob), DAY(@dob)) > CAST(GETDATE() AS DATE)) THEN 1 ELSE 0 END,
      updated_at = SYSDATETIME()
  WHERE id = @id;

  -- 2) Recompute total *from the row's stored Q1..Q12*, not from inputs
  UPDATE dbo.Forms
  SET total_score =
        ISNULL(q1,0) + ISNULL(q2,0) + ISNULL(q3,0) + ISNULL(q4,0)
      + ISNULL(q5,0) + ISNULL(q6,0) + ISNULL(q7,0) + ISNULL(q8,0)
      + ISNULL(q9,0) + ISNULL(q10,0) + ISNULL(q11,0) + ISNULL(q12,0)
  WHERE id = @id;

  -- 3) Return fresh values
  SELECT 1 AS ok,
         'Updated successfully' AS message,
         age,
         total_score
  FROM dbo.Forms
  WHERE id = @id;
END
GO

