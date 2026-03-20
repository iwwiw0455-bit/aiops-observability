import express from "express";

const app = express();
const port = 3000;

let students = [
  { id: 1, name: "Ahmed", gpa: 3.5 },
  { id: 2, name: "Sara", gpa: 3.8 },
  { id: 3, name: "Omar", gpa: 2.9 }
];

app.use(express.json());

app.use((req, res, next) => {
  const start = Date.now();

  res.on("finish", () => {
    const ms = Date.now() - start;
    console.log(`${req.method} ${req.originalUrl} ${res.statusCode} ${ms}ms`);
  });

  next();
});

function authMiddleware(req, res, next) {
  const apiKey = req.header("x-api-key");

  if (apiKey !== "123") {
    return res.status(401).json({ message: "Unauthorized" });
  }

  next();
}

app.use("/api", authMiddleware);

app.get("/api/students", (req, res) => {
  const result = students.map(({ id, name, gpa }) => ({ id, name, gpa }));
  res.json(result);
});

app.get("/api/students/:id", (req, res) => {
  const id = parseInt(req.params.id);

  if (isNaN(id)) {
    return res.status(400).json({ message: "Invalid student ID" });
  }

  const student = students.find(s => s.id === id);

  if (!student) {
    return res.status(404).json({ message: "Student not found" });
  }

  res.json(student);
});

app.post("/api/students", (req, res) => {
  const { name, gpa } = req.body;

  if (!name || typeof name !== "string" || typeof gpa !== "number") {
    return res.status(400).json({ message: "Valid name and GPA required" });
  }

  const newId = students.length
    ? Math.max(...students.map(s => s.id)) + 1
    : 1;

  const newStudent = { id: newId, name, gpa };
  students.push(newStudent);

  res.status(201).json(newStudent);
});

app.put("/api/students/:id", (req, res) => {
  const id = parseInt(req.params.id);
  const { name, gpa } = req.body;

  if (isNaN(id)) {
    return res.status(400).json({ message: "Invalid student ID" });
  }

  if (!name || typeof name !== "string" || typeof gpa !== "number") {
    return res.status(400).json({ message: "Valid name and GPA required" });
  }

  const student = students.find(s => s.id === id);

  if (!student) {
    return res.status(404).json({ message: "Student not found" });
  }

  student.name = name;
  student.gpa = gpa;

  res.json(student);
});

app.patch("/api/students/:id", (req, res) => {
  const id = parseInt(req.params.id);

  if (isNaN(id)) {
    return res.status(400).json({ message: "Invalid student ID" });
  }

  const student = students.find(s => s.id === id);

  if (!student) {
    return res.status(404).json({ message: "Student not found" });
  }

  const { name, gpa } = req.body;

  if (name !== undefined) student.name = name;
  if (gpa !== undefined) student.gpa = gpa;

  res.json(student);
});

app.delete("/api/students/:id", (req, res) => {
  const id = parseInt(req.params.id);

  if (isNaN(id)) {
    return res.status(400).json({ message: "Invalid student ID" });
  }

  const index = students.findIndex(s => s.id === id);

  if (index === -1) {
    return res.status(404).json({ message: "Student not found" });
  }

  students.splice(index, 1);

  res.json({ message: "Student deleted" });
});

app.listen(port, () => {
  console.log(`Server running on http://localhost:${port}`);
});