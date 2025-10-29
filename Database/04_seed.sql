/* Database/04_seed.sql */
USE WaltonNeuromodDB;
GO

INSERT INTO dbo.Forms
(
    first_name, surname, dob, age,
    q1,q2,q3,q4,q5,q6,q7,q8,q9,q10,q11,q12,
    total_score, submitted_at
)
VALUES
(
    N'John', N'Doe', '1980-04-15',
    -- age will be recomputed in SP for real entries; here we just drop a sample:
    45,
    80, 5,6,7,5,6,7,5,4,6,5,7,
    (5+6+7+5+6+7+5+4+6+5+7),
    SYSUTCDATETIME()
);
GO
