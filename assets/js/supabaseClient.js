// assets/js/supabaseClient.js

const supabaseUrl = 'https://dzcxptxqauekqkbbebem.supabase.co';
const supabaseKey = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImR6Y3hwdHhxYXVla3FrYmJlYmVtIiwicm9sZSI6ImFub24iLCJpYXQiOjE3NDg5NjAyNzQsImV4cCI6MjA2NDUzNjI3NH0.fhhyySV7v0jRP8uMfIRqDwABE0WerfoibsQazsdAouA';

// Usa o objeto 'supabase' global da biblioteca para criar o nosso cliente.
const supabaseClient = supabase.createClient(supabaseUrl, supabaseKey);

// Tornamos o nosso cliente configurado acessível a outros scripts.
window.supabase = supabaseClient;

console.log("Cliente Supabase inicializado com sucesso!");