# Flask App (app.py)
from flask import Flask, request, jsonify, render_template, redirect, url_for, session
from flask_mysqldb import MySQL
import firebase_admin
from firebase_admin import credentials, auth
import random

app = Flask(__name__)
app.secret_key = 'super_secret_key'

# Firebase Admin Init
cred = credentials.Certificate("firebase-adminsdk.json")  # Replace with your actual file
firebase_admin.initialize_app(cred)

# MySQL Config (XAMPP)
app.config['MYSQL_HOST'] = 'localhost'
app.config['MYSQL_USER'] = 'root'
app.config['MYSQL_PASSWORD'] = ''
app.config['MYSQL_DB'] = 'phr_system'

mysql = MySQL(app)

@app.route('/')
def index():
    return render_template('login.html')

@app.route('/verify_token', methods=['POST'])
def verify_token():
    id_token = request.json.get('idToken')
    try:
        decoded_token = auth.verify_id_token(id_token)
        email = decoded_token['email']
        name = decoded_token.get('name', email.split('@')[0])

        cur = mysql.connection.cursor()
        cur.execute("SELECT * FROM users WHERE email = %s", (email,))
        user = cur.fetchone()

        if not user:
            cur.execute("INSERT INTO users (name, email, role) VALUES (%s, %s, %s)", (name, email, 'Patient'))
            mysql.connection.commit()

        cur.execute("SELECT * FROM users WHERE email = %s", (email,))
        user = cur.fetchone()
        user_id, name, email, _, role, _ = user

        session['user_id'] = user_id
        session['name'] = name
        session['role'] = role

        if role == 'Doctor':
            return jsonify({'redirect': url_for('doctor_dashboard')})
        else:
            return jsonify({'redirect': url_for('patient_dashboard')})

    except Exception as e:
        return jsonify({'error': str(e)}), 401

@app.route('/doctor_dashboard')
def doctor_dashboard():
    if 'user_id' not in session or session['role'] != 'Doctor':
        return redirect(url_for('index'))

    cur = mysql.connection.cursor()
    cur.execute("SELECT * FROM doctors WHERE user_id = %s", (session['user_id'],))
    doctor = cur.fetchone()

    cur.execute("SELECT * FROM patients WHERE doctor_id = %s", (session['user_id'],))
    patients = cur.fetchall()
    cur.close()

    return render_template('doctor_dashboard.html', doctor=doctor, patients=patients)

@app.route('/update_patient', methods=['POST'])
def update_patient():
    if 'user_id' not in session or session['role'] != 'Doctor':
        return redirect(url_for('index'))

    patient_id = request.form['patient_id']
    diagnosis = request.form['diagnosis']
    treatment = request.form['treatment']

    cur = mysql.connection.cursor()
    cur.execute("INSERT INTO treatment_history (patient_id, doctor_id, diagnosis, treatment) VALUES (%s, %s, %s, %s)",
                (patient_id, session['user_id'], diagnosis, treatment))
    mysql.connection.commit()
    cur.close()

    return redirect(url_for('doctor_dashboard'))

@app.route('/patient_dashboard')
def patient_dashboard():
    if 'user_id' not in session or session['role'] != 'Patient':
        return redirect(url_for('index'))

    cur = mysql.connection.cursor()
    cur.execute("SELECT * FROM users WHERE id = %s", (session['user_id'],))
    patient = cur.fetchone()

    cur.execute("SELECT * FROM doctors")
    doctors = cur.fetchall()
    assigned_doctor = random.choice(doctors)

    cur.execute("INSERT INTO patients (user_id, doctor_id) SELECT %s, %s WHERE NOT EXISTS (SELECT 1 FROM patients WHERE user_id = %s)",
                (session['user_id'], assigned_doctor[0], session['user_id']))
    mysql.connection.commit()

    cur.execute("SELECT d.name, d.specialization FROM doctors d JOIN patients p ON d.id = p.doctor_id WHERE p.user_id = %s", (session['user_id'],))
    doctor_info = cur.fetchone()

    cur.execute("SELECT diagnosis, treatment FROM treatment_history WHERE patient_id = %s", (session['user_id'],))
    history = cur.fetchall()
    cur.close()

    return render_template('patient_dashboard.html', patient=patient, doctor=doctor_info, history=history)

@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('index'))

if __name__ == '__main__':
    app.run(debug=True)
